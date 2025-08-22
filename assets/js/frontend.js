/**
 * Timed Quiz Contest - Frontend JavaScript (Fixed)
 * Features:
 * 1. Persistent timer across reloads
 * 2. Manual submit button works in all modes
 * 3. Auto-clear timer on submit or time up
 * 4. Resume on same question after reload in single-question mode
 * 5. Fixed AJAX submission handling
 */
(function ($) {
  'use strict';

  const TQCFrontend = {
    state: {
      quizTimer: null,
      timeRemaining: 0,
      quizCompleted: false,
      quizSubmitted: false,
      singleQuestionMode: false,
      currentQuestionIndex: 0,
      totalQuestions: 0,
      answers: {},
      skippedQuestions: [],
      questionStartTimes: {},
      autoSubmitEnabled: false,
      skipEnabled: false,
      skipPoints: 0,
      currentQuizId: null
    },

    init: function () {
      this.loadQuizSettings();
      this.bindEvents();
      if (this.state.singleQuestionMode) {
        this.initializeSingleQuestionMode();
      }
      this.initializeTimer();
    },

    loadQuizSettings: function () {
      const quizForm = $('#tqc-quiz-form');
      if (!quizForm.length) return;

      this.state.currentQuizId = quizForm.find('input[name="quiz_id"]').val();
      this.state.singleQuestionMode = quizForm.attr('data-single-mode') === '1';
      this.state.autoSubmitEnabled = quizForm.attr('data-auto-submit') === '1';
      this.state.skipEnabled = quizForm.attr('data-enable-skip') === '1';
      this.state.skipPoints = parseInt(quizForm.attr('data-skip-points')) || 0;
    },

    initializeSingleQuestionMode: function () {
      this.state.totalQuestions = $('.tqc-question-slide').length;
      this.state.answers = {};
      this.state.skippedQuestions = [];
      this.state.questionStartTimes = {};

      if (!this.state.totalQuestions) return;

      // Resume question from storage
      const savedIndex = parseInt(localStorage.getItem(`tqc_current_question_${this.state.currentQuizId}`));
      if (!isNaN(savedIndex) && savedIndex >= 0 && savedIndex < this.state.totalQuestions) {
        this.state.currentQuestionIndex = savedIndex;
      } else {
        this.state.currentQuestionIndex = 0;
      }

      this.showQuestion(this.state.currentQuestionIndex);
      this.updateProgress();
      this.bindSingleQuestionEvents();
    },

    bindEvents: function () {
      const self = this;

      $('#tqc-registration-form').on('submit', function (e) {
        e.preventDefault();
        self.handleRegistration($(this));
      });

      // Manual submit works in all modes
      $(document).on('click', '#tqc-submit-quiz', function (e) {
        e.preventDefault();
        const form = $('#tqc-quiz-form');
        if (self.state.singleQuestionMode) {
          self.handleSingleQuestionSubmission(form);
        } else {
          self.handleTraditionalQuizSubmission(form);
        }
      });

      if (!this.state.singleQuestionMode) {
        $('#tqc-quiz-form').on('submit', function (e) {
          e.preventDefault();
          self.handleTraditionalQuizSubmission($(this));
        });
      }
    },

    bindSingleQuestionEvents: function () {
      const self = this;

      $(document).on('click', '.tqc-btn-next', function (e) {
        e.preventDefault();
        self.handleNextQuestion();
      });

      $(document).on('click', '.tqc-btn-skip', function (e) {
        e.preventDefault();
        self.handleSkipQuestion();
      });

      $(document).on('change', '.tqc-question-slide input[type="radio"]', function () {
        self.handleOptionSelection($(this));
      });
    },

    showQuestion: function (index) {
      $('.tqc-question-slide').hide();
      $('.tqc-question-slide').eq(index).show();
      this.state.currentQuestionIndex = index;
      localStorage.setItem(`tqc_current_question_${this.state.currentQuizId}`, index);
      this.updateProgress();
      this.state.questionStartTimes[index] = Date.now();
    },

    updateProgress: function () {
      if (!this.state.singleQuestionMode) return;
      const progress = ((this.state.currentQuestionIndex + 1) / this.state.totalQuestions) * 100;
      $('.tqc-progress-fill').css('width', progress + '%');
      $('#tqc-current-question').text(this.state.currentQuestionIndex + 1);
    },

    handleOptionSelection: function (radioInput) {
      const questionId = radioInput.attr('name').replace('question_', '');
      const answer = radioInput.val();
      this.state.answers[questionId] = { answer, timestamp: Date.now() };
    },

    handleNextQuestion: function () {
      const currentSlide = $('.tqc-question-slide').eq(this.state.currentQuestionIndex);
      const questionId = currentSlide.data('question-id');
      const timeSpent = Date.now() - this.state.questionStartTimes[this.state.currentQuestionIndex];
      if (this.state.answers[questionId]) {
        this.state.answers[questionId].timeSpent = timeSpent;
      }
      const nextIndex = this.state.currentQuestionIndex + 1;
      if (nextIndex < this.state.totalQuestions) {
        this.showQuestion(nextIndex);
      } else {
        this.handleQuizCompletion();
      }
    },

    handleSkipQuestion: function () {
      const currentSlide = $('.tqc-question-slide').eq(this.state.currentQuestionIndex);
      const questionId = currentSlide.data('question-id');
      const timeSpent = Date.now() - this.state.questionStartTimes[this.state.currentQuestionIndex];
      this.state.answers[questionId] = {
        answer: null,
        skipped: true,
        timestamp: Date.now(),
        timeSpent: timeSpent
      };
      this.state.skippedQuestions.push(questionId);
      const nextIndex = this.state.currentQuestionIndex + 1;
      if (nextIndex < this.state.totalQuestions) {
        this.showQuestion(nextIndex);
      } else {
        this.handleQuizCompletion();
      }
    },

    initializeTimer: function () {
      const countdownElement = $('#tqc-countdown');
      if (!countdownElement.length) return;

      const quizId = this.state.currentQuizId;
      const storageKey = `tqc_time_remaining_${quizId}`;
      const savedTime = localStorage.getItem(storageKey);
      const timeLimit = parseInt(countdownElement.attr('data-time-limit')) || 0;
      if (timeLimit <= 0) return;

      this.state.timeRemaining = savedTime && !isNaN(savedTime) ? parseInt(savedTime) : timeLimit;
      this.updateTimerDisplay();

      this.state.quizTimer = setInterval(() => {
        this.state.timeRemaining--;
        localStorage.setItem(storageKey, this.state.timeRemaining);
        this.updateTimerDisplay();
        if (this.state.timeRemaining <= 0) {
          localStorage.removeItem(storageKey);
          this.handleTimeUp();
        }
      }, 1000);
    },

    updateTimerDisplay: function () {
      const minutes = Math.floor(this.state.timeRemaining / 60);
      const seconds = this.state.timeRemaining % 60;
      $('#tqc-countdown').text(`${minutes}:${seconds.toString().padStart(2, '0')}`);
    },

    handleTimeUp: function () {
      if (this.state.quizSubmitted || this.state.quizCompleted) return;
      clearInterval(this.state.quizTimer);
      localStorage.removeItem(`tqc_time_remaining_${this.state.currentQuizId}`);
      if (this.state.autoSubmitEnabled) {
        this.autoSubmitQuiz();
      } else {
        $('#tqc-submit-quiz').show();
        this.handleQuizCompletion();
      }
    },

    handleQuizCompletion: function () {
      this.state.quizCompleted = true;
      $('#tqc-submit-quiz').show();
    },

    handleSingleQuestionSubmission: function (form) {
      if (this.state.quizSubmitted) return;
      this.state.quizSubmitted = true;

      // Clear timers and storage
      if (this.state.quizTimer) {
        clearInterval(this.state.quizTimer);
      }
      localStorage.removeItem(`tqc_time_remaining_${this.state.currentQuizId}`);
      localStorage.removeItem(`tqc_current_question_${this.state.currentQuizId}`);

      // Prepare data for submission - use regular POST data instead of FormData
      const submitData = {
        action: 'tqc_submit_quiz',
        tqc_quiz_nonce: form.find('input[name="tqc_quiz_nonce"]').val(),
        quiz_id: form.find('input[name="quiz_id"]').val(),
        user_id: form.find('input[name="user_id"]').val(),
        single_question_mode: '1',
        answers_data: JSON.stringify(this.state.answers),
        skipped_questions: JSON.stringify(this.state.skippedQuestions),
        time_taken: this.calculateTimeTaken()
      };

      $('#tqc-calculating').show();
      form.hide();

      $.ajax({
        url: tqc_ajax.ajax_url,
        type: 'POST',
        data: submitData,
        dataType: 'json',
        success: (response) => {
          if (response && response.success) {
            location.reload();
            this.showResult(response.data);
          } else {
            console.error('Quiz submission failed:', response);
            alert(response.data && response.data.message ? response.data.message : 'Quiz submission failed. Please try again.');
            this.state.quizSubmitted = false;
            form.show();
          }
        },
        error: (xhr, status, error) => {
          console.error('AJAX error:', error);
          console.error('Response:', xhr.responseText);
          alert('Network error. Please check your connection and try again.');
          this.state.quizSubmitted = false;
          form.show();
        },
        complete: () => $('#tqc-calculating').hide()
      });
    },

    handleTraditionalQuizSubmission: function (form) {
      if (this.state.quizSubmitted) return;
      this.state.quizSubmitted = true;

      // Clear timers and storage
      if (this.state.quizTimer) {
        clearInterval(this.state.quizTimer);
      }
      localStorage.removeItem(`tqc_time_remaining_${this.state.currentQuizId}`);
      localStorage.removeItem(`tqc_current_question_${this.state.currentQuizId}`);

      $('#tqc-calculating').show();
      form.hide();

      $.ajax({
        url: tqc_ajax.ajax_url,
        type: 'POST',
        data: form.serialize() + '&action=tqc_submit_quiz&time_taken=' + this.calculateTimeTaken(),
        dataType: 'json',
        success: (response) => {
          if (response && response.success) {
            this.showResult(response.data);
          } else {
            console.error('Quiz submission failed:', response);
            alert(response.data && response.data.message ? response.data.message : 'Quiz submission failed. Please try again.');
            this.state.quizSubmitted = false;
            form.show();
          }
        },
        error: (xhr, status, error) => {
          console.error('AJAX error:', error);
          console.error('Response:', xhr.responseText);
          alert('Network error. Please check your connection and try again.');
          this.state.quizSubmitted = false;
          form.show();
        },
        complete: () => $('#tqc-calculating').hide()
      });
    },

    autoSubmitQuiz: function () {
      if (this.state.quizSubmitted) return;
      this.state.quizSubmitted = true;

      // Clear timers and storage
      if (this.state.quizTimer) {
        clearInterval(this.state.quizTimer);
      }
      localStorage.removeItem(`tqc_time_remaining_${this.state.currentQuizId}`);
      localStorage.removeItem(`tqc_current_question_${this.state.currentQuizId}`);

      const form = $('#tqc-quiz-form');
      let answers = {};

      if (this.state.singleQuestionMode) {
        answers = this.state.answers;
      } else {
        form.find('input[type="radio"]:checked').each(function () {
          const qid = $(this).attr('name').replace('question_', '');
          answers[qid] = $(this).val();
        });
      }

      $.post(tqc_ajax.ajax_url, {
        action: 'tqc_auto_submit_quiz',
        quiz_id: this.state.currentQuizId,
        user_id: form.find('input[name="user_id"]').val(),
        answers: JSON.stringify(answers),
        time_taken: this.calculateTimeTaken(),
        nonce: tqc_ajax.nonce
      }, (response) => {
        if (response && response.success) {
          location.reload();
          //this.showResult(response.data);

        } else {
          console.error('Auto submit failed:', response);
          this.state.quizSubmitted = false;
        }
      }, 'json');
    },

    calculateTimeTaken: function () {
      const timeLimit = parseInt($('#tqc-countdown').attr('data-time-limit')) || 0;
      return timeLimit - this.state.timeRemaining;
    },

    handleRegistration: function (form) {
      const btn = form.find('button[type="submit"]');
      const txt = btn.text();
      btn.prop('disabled', true).text('Registering...');

      $.post(tqc_ajax.ajax_url, form.serialize() + '&action=tqc_register_user', (response) => {
        if (response && response.success) {
          location.reload();
        } else {
          console.error('Registration failed:', response);
          alert(response.data && response.data.message ? response.data.message : 'Registration failed. Please try again.');
          btn.prop('disabled', false).text(txt);
        }
      }, 'json').fail((xhr, status, error) => {
        console.error('Registration AJAX error:', error);
        alert('Network error. Please check your connection and try again.');
        btn.prop('disabled', false).text(txt);
      });
    },

    showResult: function (data) {
      this.state.quizCompleted = true;
      const resultHtml = `
        <div class="tqc-result-container">
          <h2>Quiz Completed!</h2>
          <div class="tqc-score-display">
            <p><strong>Your Score:</strong> ${data.score} points</p>
            <p><strong>Correct Answers:</strong> ${data.correct_answers}/${data.total_questions}</p>
            ${data.skipped_questions > 0 ? `<p><strong>Skipped Questions:</strong> ${data.skipped_questions}</p>` : ''}
            ${data.negative_points > 0 ? `<p><strong>Penalty Points:</strong> -${data.negative_points}</p>` : ''}
          </div>
          ${data.user_rank ? `<p><strong>Your Rank:</strong> #${data.user_rank}</p>` : ''}
        </div>
      `;
      $('#tqc-result').show().html(resultHtml);
    }
  };

  $(document).ready(() => {
    TQCFrontend.init();
  });

})(jQuery);
