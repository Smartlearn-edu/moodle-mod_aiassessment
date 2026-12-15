// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Interactive chat and assessment frontend module for mod_aiassessment.
 *
 * @module      mod_aiassessment/chat
 * @copyright   2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define(['jquery', 'core/ajax', 'core/notification', 'core/str'], function($, Ajax, Notification, Str) {
    'use strict';

    var Chat = {
        cmid: 0,
        attemptid: 0,
        minTurns: 3,
        maxTurns: 8,
        turnsCount: 0,
        endingMode: 'student_submit',
        isSubmitting: false,
        roleAssistant: 'AI Examiner',
        roleUser: 'You',

        /**
         * Initialize the chat assessment interface.
         *
         * @param {Object} config Configuration parameters.
         */
        init: function(config) {
            this.cmid = parseInt(config.cmid, 10);
            this.attemptid = parseInt(config.attemptid, 10);
            this.minTurns = parseInt(config.minTurns, 10) || 3;
            this.maxTurns = parseInt(config.maxTurns, 10) || 8;
            this.turnsCount = parseInt(config.turnsCount, 10) || 0;
            this.endingMode = config.endingMode || 'student_submit';
            this.roleAssistant = config.roleAssistant || 'AI Examiner';
            this.roleUser = config.roleUser || 'You';

            this.bindEvents();
            this.scrollToBottom();
            this.updateTurnUI();
        },

        /**
         * Binds DOM event listeners.
         */
        bindEvents: function() {
            var self = this;
            var $input = $('#ai-chat-input');
            var $sendBtn = $('#ai-chat-send-btn');
            var $submitBtn = $('#ai-chat-submit-btn');

            $input.on('keydown', function(e) {
                if (e.which === 13 && !e.shiftKey) {
                    e.preventDefault();
                    self.sendMessage();
                }
            });

            $input.on('input', function() {
                this.style.height = 'auto';
                this.style.height = Math.min(this.scrollHeight, 160) + 'px';
            });

            $sendBtn.on('click', function(e) {
                e.preventDefault();
                self.sendMessage();
            });

            $submitBtn.on('click', function(e) {
                e.preventDefault();
                if ($submitBtn.prop('disabled') || (self.endingMode === 'student_submit' && self.turnsCount < self.minTurns)) {
                    return false;
                }
                var msg = $submitBtn.data('confirm') || 'Are you sure you want to finish and submit for grading?';
                Str.get_strings([
                    {key: 'submit_confirm_title', component: 'mod_aiassessment'},
                    {key: 'submit_btn_confirm', component: 'mod_aiassessment'},
                    {key: 'cancel', component: 'mod_aiassessment'}
                ]).done(function(strs) {
                    Notification.confirm(strs[0], msg, strs[1], strs[2], function() {
                        self.submitAssessment();
                    });
                }).fail(function() {
                    Notification.confirm('Submit Assessment?', msg, 'Submit', 'Cancel', function() {
                        self.submitAssessment();
                    });
                });
            });
        },

        /**
         * Sends student message to server via AJAX.
         */
        sendMessage: function() {
            var self = this;
            var $input = $('#ai-chat-input');
            var message = $input.val().trim();

            if (!message || this.isSubmitting) {
                return;
            }

            this.isSubmitting = true;
            $input.val('').css('height', 'auto');
            this.appendMessageBubble('user', message);
            this.showTyping(true);
            this.setInputsDisabled(true);

            var request = {
                methodname: 'mod_aiassessment_send_message',
                args: {
                    cmid: self.cmid,
                    attemptid: self.attemptid,
                    message: message
                }
            };

            Ajax.call([request])[0].done(function(response) {
                self.showTyping(false);
                self.setInputsDisabled(false);
                self.isSubmitting = false;

                if (response.success) {
                    self.appendMessageBubble('assistant', response.message);
                    self.turnsCount = response.turns_count;
                    self.updateTurnUI(response.can_submit);

                    if (response.is_graded && response.evaluation_json) {
                        try {
                            var evalData = JSON.parse(response.evaluation_json);
                            self.showEvaluationResults(evalData);
                        } catch (err) {
                            window.location.reload();
                        }
                    }
                } else {
                    Notification.addNotification({
                        message: response.message || 'Failed to send message.',
                        type: 'error'
                    });
                }
            }).fail(function(ex) {
                self.showTyping(false);
                self.setInputsDisabled(false);
                self.isSubmitting = false;
                Notification.exception(ex);
            });
        },

        /**
         * Triggers manual attempt submission for grading.
         */
        submitAssessment: function() {
            var self = this;
            this.setInputsDisabled(true);
            $('#ai-chat-evaluating-overlay').removeClass('d-none');

            var request = {
                methodname: 'mod_aiassessment_submit_attempt',
                args: {
                    cmid: self.cmid,
                    attemptid: self.attemptid
                }
            };

            Ajax.call([request])[0].done(function(response) {
                if (response.success && response.evaluation_json) {
                    try {
                        var evalData = JSON.parse(response.evaluation_json);
                        self.showEvaluationResults(evalData);
                    } catch (err) {
                        window.location.reload();
                    }
                } else {
                    $('#ai-chat-evaluating-overlay').addClass('d-none');
                    self.setInputsDisabled(false);
                    Notification.addNotification({
                        message: 'Error evaluating assessment.',
                        type: 'error'
                    });
                }
            }).fail(function(ex) {
                $('#ai-chat-evaluating-overlay').addClass('d-none');
                self.setInputsDisabled(false);
                Notification.exception(ex);
            });
        },

        /**
         * Appends a message bubble into the conversation stream.
         *
         * @param {string} role 'user' or 'assistant'.
         * @param {string} text Message text content.
         */
        appendMessageBubble: function(role, text) {
            var $messagesList = $('#ai-chat-messages');
            var isUser = (role === 'user');
            var bubbleClass = isUser ? 'ai-bubble-user' : 'ai-bubble-assistant';
            var senderName = this.escapeHtml(isUser ? this.roleUser : this.roleAssistant);
            var avatarIcon = isUser ? 'fa-user' : 'fa-robot';
            var formattedContent = isUser ? this.escapeHtml(text) : this.formatMarkdown(text);

            var timeStr = new Date().toLocaleTimeString([], {hour: '2-digit', minute: '2-digit'});

            var html = '<div class="ai-message-row ' + (isUser ? 'justify-content-end' : 'justify-content-start') + ' d-flex mb-3">' +
                '<div class="ai-bubble ' + bubbleClass + ' p-3 shadow-sm rounded-4">' +
                '<div class="ai-bubble-header d-flex align-items-center mb-1 small text-muted">' +
                '<i class="fa ' + avatarIcon + ' me-1"></i><strong>' + senderName + '</strong>' +
                '<span class="ms-auto ps-2">' + timeStr + '</span>' +
                '</div>' +
                '<div class="ai-bubble-body">' + formattedContent + '</div>' +
                '</div></div>';

            $messagesList.append(html);
            this.scrollToBottom();
        },

        /**
         * Updates turns badge and submit button state.
         *
         * @param {boolean} canSubmit Whether submission is allowed.
         */
        updateTurnUI: function(canSubmit) {
            var $turnBadge = $('#ai-chat-turn-badge');
            var $submitBtn = $('#ai-chat-submit-btn');

            $turnBadge.text('Turn ' + this.turnsCount + ' / ' + this.maxTurns);

            if (canSubmit === true || (this.endingMode === 'student_submit' && this.turnsCount >= this.minTurns)) {
                $submitBtn.prop('disabled', false).removeClass('btn-secondary').addClass('btn-success');
            } else if (this.endingMode === 'student_submit') {
                $submitBtn.prop('disabled', true);
            }
        },

        /**
         * Shows or hides the typing animation indicator.
         *
         * @param {boolean} show Show flag.
         */
        showTyping: function(show) {
            var $typing = $('#ai-chat-typing-indicator');
            if (show) {
                $typing.removeClass('d-none');
                this.scrollToBottom();
            } else {
                $typing.addClass('d-none');
            }
        },

        /**
         * Enables or disables inputs during request processing.
         *
         * @param {boolean} disabled Disabled flag.
         */
        setInputsDisabled: function(disabled) {
            $('#ai-chat-input').prop('disabled', disabled);
            $('#ai-chat-send-btn').prop('disabled', disabled);
            if (!disabled) {
                $('#ai-chat-input').focus();
            }
        },

        /**
         * Scrolls the conversation window to the bottom.
         */
        scrollToBottom: function() {
            var container = document.getElementById('ai-chat-messages');
            if (container) {
                container.scrollTop = container.scrollHeight;
            }
        },

        /**
         * Displays the post-grading results view dynamically.
         *
         * @param {Object} evalData Evaluation result payload.
         */
        showEvaluationResults: function(evalData) {
            var self = this;
            $('#ai-chat-container').addClass('d-none');
            $('#ai-results-container').removeClass('d-none');

            $('#ai-result-score').text(evalData.final_grade);
            $('#ai-result-summary').html(this.formatMarkdown(evalData.feedback_summary || ''));

            var $criteriaList = $('#ai-result-criteria');
            $criteriaList.empty();

            if (evalData.criteria && evalData.criteria.length) {
                evalData.criteria.forEach(function(c) {
                    var critScore = parseInt(c.score, 10) || 0;
                    var critHtml = '<div class="card mb-2 border-0 bg-light shadow-sm">' +
                        '<div class="card-body p-3">' +
                        '<div class="d-flex justify-content-between align-items-center mb-1">' +
                        '<h6 class="mb-0 fw-bold">' + self.escapeHtml(c.name || '') + '</h6>' +
                        '<span class="badge bg-primary rounded-pill">' + critScore + '%</span>' +
                        '</div>' +
                        '<p class="small text-muted mb-0">' + self.escapeHtml(c.feedback || '') + '</p>' +
                        '</div></div>';
                    $criteriaList.append(critHtml);
                });
            }

            var $strengthsList = $('#ai-result-strengths');
            $strengthsList.empty();
            if (evalData.strengths && evalData.strengths.length) {
                evalData.strengths.forEach(function(s) {
                    $strengthsList.append(
                        '<li class="list-group-item border-0 ps-0 text-success">' +
                        '<i class="fa fa-check-circle me-2"></i>' + self.escapeHtml(s) + '</li>'
                    );
                });
            }

            var $improvementsList = $('#ai-result-improvements');
            $improvementsList.empty();
            if (evalData.improvements && evalData.improvements.length) {
                evalData.improvements.forEach(function(imp) {
                    $improvementsList.append(
                        '<li class="list-group-item border-0 ps-0 text-warning">' +
                        '<i class="fa fa-arrow-circle-up me-2"></i>' + self.escapeHtml(imp) + '</li>'
                    );
                });
            }
        },

        /**
         * Escapes raw HTML.
         *
         * @param {string} text Raw text.
         * @return {string} Escaped string.
         */
        escapeHtml: function(text) {
            return $('<div>').text(text).html().replace(/\n/g, '<br>');
        },

        /**
         * Basic Markdown parser.
         *
         * @param {string} text Markdown string.
         * @return {string} HTML string.
         */
        formatMarkdown: function(text) {
            if (!text) {
                return '';
            }
            var escaped = $('<div>').text(text).html();

            // Code blocks.
            escaped = escaped.replace(/```([\s\S]*?)```/g, '<pre class="bg-dark text-white p-2 rounded"><code>$1</code></pre>');
            // Inline code.
            escaped = escaped.replace(/`([^`]+)`/g, '<code class="px-1 bg-light rounded text-danger">$1</code>');
            // Bold.
            escaped = escaped.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
            // Italic (avoid matching math expressions like 2 * 3 * 4).
            escaped = escaped.replace(/(^|[^\w*])\*([^*\n]+)\*(?=[^\w*]|$)/g, '$1<em>$2</em>');
            // Bullet points.
            escaped = escaped.replace(/^\s*-\s+(.*)$/gm, '<li>$1</li>');
            escaped = escaped.replace(/((?:<li>.*?<\/li>\n?)+)/g, '<ul class="mb-2 ps-3">$1</ul>');
            // Line breaks.
            escaped = escaped.replace(/\n/g, '<br>');

            return escaped;
        }
    };

    return Chat;
});
