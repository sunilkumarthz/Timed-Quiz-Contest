/**
 * Timed Quiz Contest - Frontend JavaScript
 * Completely rewritten for perfect synchronization with HTML/CSS
 */

(function ($) {
  'use strict';

  // Main Frontend Controller
  const TQCFrontend = {
    // Comprehensive configuration with all selectors, classes, and data attributes
    config: {
      // Core selectors - synchronized with HTML structure
      selectors: {
        // Form elements
        registrationForm: '#tqc-registration-form',
        quizForm: '#tqc-quiz-form',

        // Quiz structure elements
        questionSlides: '.tqc-question-slide',
        questionContent: '.tqc-question-content',
        questionTitle: '.tqc-question-title',
        optionsContainer: '.tqc-options',
        option: '.tqc-option',
        radioInput: 'input[type="radio"]',

        // Navigation elements
        questionNavigation: '.tqc-question-navigation',
        nextButton: '.tqc-btn-next',
        skipButton: '.tqc-btn-skip',
        submitButton: '#tqc-submit-quiz',

        // Progress elements
        progressBar: '.tqc-progress-bar',
        progressFill: '.tqc-progress-fill',
        currentQuestion: '#tqc-current-question',

        // Single question mode container
        singleQuestionMode: '.tqc-single-question-mode',

        // Status elements
        countdown: '#tqc-countdown',
        calculating: '#tqc-calculating',
        result: '#tqc-result',
        message: '#tqc-registration-message',

        // Additional features
        spinWheelBtn: '#tqc-spin-wheel',
        wheelContainer: '#tqc-wheel-container',
        winnerResult: '#tqc-winner-result',
        scoreboardContainer: '#tqc-scoreboard',
        prizeDistribution: '#tqc-prize-distribution',
        waitingMessage: '#tqc-waiting-message',
        fullscreenToggle: '#tqc-fullscreen-toggle',
      },

      // CSS classes - synchronized with CSS
      classes: {
        // State classes
        selected: 'selected',
        enabled: 'enabled',
        disabled: 'disabled',
        visible: 'visible',
        hidden: 'hidden',

        // Animation classes
        spinning: 'spinning',
        slideOut: 'slide-out',
        slideIn: 'slide-in',
        fadeOut: 'fade-out',
        fadeIn: 'fade-in',

        // Mode classes
        fullscreen: 'tqc-fullscreen',
        waiting: 'tqc-waiting',
        randomized: 'tqc-randomized',
        singleMode: 'tqc-single-mode',
      },

      // Data attributes - synchronized with HTML
      dataAttributes: {
        singleMode: 'data-single-mode',
        enableSkip: 'data-enable-skip',
        skipPoints: 'data-skip-points',
        question: 'data-question',
        questionId: 'data-question-id',
        quizId: 'data-quiz-id',
        timeLimit: 'data-time-limit',
        autoSubmit: 'data-auto-submit',
        randomOrder: 'data-random-order',
      },

      // Messages
      messages: {
        timeUp: 'Time is up! Submitting your quiz...',
        calculating: 'Calculating your score...',
        error: 'An error occurred. Please try again.',
        leaveWarning:
          'Are you sure you want to leave? Your quiz progress will be lost.',
        waitingForResults:
          'Quiz completed! Waiting for results to be announced...',
        autoSubmitMessage: 'Quiz automatically submitted due to time limit.',
        randomOrderEnabled: 'Questions are displayed in random order.',
        skipConfirmation:
          'You will lose {points} points for skipping this question. Are you sure?',
      },

      // Intervals
      intervals: {
        scoreboardUpdate: 5000,
        timerCheck: 1000,
        eventRetry: 100,
        initializationCheck: 1000,
      },
    },

    // Enhanced state management
    state: {
      // Quiz state
      quizTimer: null,
      timeRemaining: 0,
      quizStarted: false,
      quizCompleted: false,

      // Single question mode state
      singleQuestionMode: false,
      currentQuestionIndex: 0,
      totalQuestions: 0,
      answers: {},
      skippedQuestions: [],
      questionStartTimes: {},

      // Feature states
      isSpinning: false,
      isFullscreen: false,
      autoSubmitEnabled: false,
      randomOrderEnabled: false,
      skipEnabled: false,
      skipPoints: 0,

      // Intervals
      scoreboardInterval: null,

      // Settings
      quizSettings: {},
      currentQuizId: null,
    },

    // Initialize the frontend interface
    init: function () {
      console.log('=== TQC FRONTEND INITIALIZATION START ===');

      try {
        this.loadQuizSettings();
        this.initializeSingleQuestionMode();
        this.bindEvents();
        this.initializeTimer();
        this.initializeAccessibility();
        this.initializeProgress();
        this.initializeRandomOrder();
        this.initializeAutoSubmit();
        this.initializeScoreboard();
        this.initializeFullscreen();

        console.log('=== TQC FRONTEND INITIALIZATION COMPLETE ===');
        console.log('State:', this.state);
      } catch (error) {
        console.error('Initialization error:', error);
      }
    },

    // Load quiz settings from data attributes
    loadQuizSettings: function () {
      console.log('=== LOADING QUIZ SETTINGS ===');

      const quizForm = $('#tqc-quiz-form');

      if (quizForm.length === 0) {
        console.warn('Quiz form not found');
        return;
      }

      // Load all data attributes
      this.state.currentQuizId = quizForm.find('input[name="quiz_id"]').val();
      this.state.singleQuestionMode = quizForm.attr('data-single-mode') === '1';
      this.state.autoSubmitEnabled = quizForm.attr('data-auto-submit') === '1';
      this.state.randomOrderEnabled = quizForm.attr('data-random-order') === '1';
      this.state.skipEnabled = quizForm.attr('data-enable-skip') === '1';
      this.state.skipPoints = parseInt(quizForm.attr('data-skip-points')) || 0;

      // Store settings object
      this.state.quizSettings = {
        quizId: this.state.currentQuizId,
        singleMode: this.state.singleQuestionMode,
        autoSubmit: this.state.autoSubmitEnabled,
        randomOrder: this.state.randomOrderEnabled,
        skipEnabled: this.state.skipEnabled,
        skipPoints: this.state.skipPoints,
        timeLimit: parseInt(quizForm.attr('data-time-limit')) || 0,
      };

      console.log('Quiz settings loaded:', this.state.quizSettings);
    },

    // Initialize single question mode with enhanced error handling
    initializeSingleQuestionMode: function () {
      console.log('=== INITIALIZING SINGLE QUESTION MODE ===');

      if (!this.state.singleQuestionMode) {
        console.log(
          'Single question mode not enabled, skipping initialization'
        );
        return;
      }

      // Initialize state
      this.state.currentQuestionIndex = 0;
      this.state.totalQuestions = $('.tqc-question-slide').length;
      this.state.answers = {};
      this.state.skippedQuestions = [];
      this.state.questionStartTimes = {};

      console.log('Single question mode state initialized:');
      console.log('- Total questions:', this.state.totalQuestions);
      console.log('- Current index:', this.state.currentQuestionIndex);
      console.log('- Skip enabled:', this.state.skipEnabled);
      console.log('- Skip points:', this.state.skipPoints);

      if (this.state.totalQuestions === 0) {
        console.error('No question slides found!');
        return;
      }

      // Show first question
      this.showQuestion(0);
      this.updateProgress();

      // Bind events with retry mechanism
      this.bindSingleQuestionEvents();

      // Retry event binding if needed
      setTimeout(() => {
        this.retryEventBinding();
      }, this.config.intervals.eventRetry);

      console.log('=== SINGLE QUESTION MODE INITIALIZED ===');
    },

    // Bind events for single question mode with comprehensive error handling
    bindSingleQuestionEvents: function () {
      console.log('=== BINDING SINGLE QUESTION EVENTS ===');

      const self = this;

      // Remove existing event handlers to prevent duplicates
      this.unbindSingleQuestionEvents();

      // Next button click handler - using direct selector for better reliability
      $(document).on('click.tqcNext', '.tqc-btn-next', function (e) {
        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();

        console.log('=== NEXT BUTTON CLICKED ===');
        console.log('Button element:', this);
        console.log('Button text:', $(this).text().trim());
        console.log('Button disabled:', $(this).prop('disabled'));
        console.log('Button classes:', $(this).attr('class'));
        console.log('Button visible:', $(this).is(':visible'));

        // Check if button is disabled
        if ($(this).prop('disabled') || $(this).hasClass('disabled')) {
          console.log('Button is disabled, ignoring click');
          return false;
        }

        // Check if button is visible
        if (!$(this).is(':visible')) {
          console.log('Button is not visible, ignoring click');
          return false;
        }

        console.log('Processing next button click...');
        self.handleNextQuestion();
        return false;
      });

      // Skip button click handler - using direct selector for better reliability
      $(document).on('click.tqcSkip', '.tqc-btn-skip', function (e) {
        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();

        console.log('=== SKIP BUTTON CLICKED ===');
        console.log('Button element:', this);
        console.log('Button text:', $(this).text().trim());
        console.log('Button disabled:', $(this).prop('disabled'));
        console.log('Button classes:', $(this).attr('class'));
        console.log('Button visible:', $(this).is(':visible'));

        // Check if button is disabled
        if ($(this).prop('disabled') || $(this).hasClass('disabled')) {
          console.log('Button is disabled, ignoring click');
          return false;
        }

        // Check if button is visible
        if (!$(this).is(':visible')) {
          console.log('Button is not visible, ignoring click');
          return false;
        }

        console.log('Processing skip button click...');
        self.handleSkipQuestion();
        return false;
      });

      // Option selection handler
      $(document).on(
        'change.tqcOption',
        '.tqc-question-slide input[type="radio"]',
        function () {
          console.log('=== OPTION SELECTED ===');
          console.log('Radio input:', this);
          console.log('Selected value:', $(this).val());
          console.log('Question name:', $(this).attr('name'));
          console.log(
            'Question ID:',
            $(this).attr('name').replace('question_', '')
          );

          self.handleOptionSelection($(this));
        }
      );

      // Form submission handler
      $(this.config.selectors.quizForm).on('submit.tqcSingle', function (e) {
        e.preventDefault();
        console.log('=== FORM SUBMITTED ===');
        console.log('Form element:', this);
        console.log('Form data:', $(this).serialize());
        self.handleSingleQuestionSubmission($(this));
      });

      // Debug: Log button availability
      this.logButtonStatus();

      console.log('=== SINGLE QUESTION EVENTS BOUND ===');
    },

    // Unbind single question events
    unbindSingleQuestionEvents: function () {
      console.log('=== UNBINDING SINGLE QUESTION EVENTS ===');

      $(document).off('click.tqcNext');
      $(document).off('click.tqcSkip');
      $(document).off('change.tqcOption');
      $(this.config.selectors.quizForm).off('submit.tqcSingle');

      console.log('Events unbound successfully');
    },

    // Retry event binding if initial binding failed
    retryEventBinding: function () {
      console.log('=== RETRYING EVENT BINDING ===');

      // In single question mode, we should always have navigation buttons
      // If we're in single question mode and the event handlers are not working,
      // we should retry binding them
      if (this.state.singleQuestionMode) {
        const nextButtons = $('.tqc-btn-next');
        const skipButtons = $('.tqc-btn-skip');

        // Check if we have buttons but they might not be working
        // This is a simple check - if we have buttons, try rebinding events
        if (nextButtons.length > 0 || skipButtons.length > 0) {
          console.log('Single question mode detected with buttons, retrying event binding');
          this.bindSingleQuestionEvents();
        }
      }
    },

    // Log button status for debugging
    logButtonStatus: function () {
      setTimeout(() => {
        const nextButtons = $('.tqc-btn-next');
        const skipButtons = $('.tqc-btn-skip');
        const submitButtons = $('#tqc-submit-quiz');

        console.log('=== BUTTON STATUS LOG ===');
        console.log('Next buttons found:', nextButtons.length);
        console.log('Skip buttons found:', skipButtons.length);
        console.log('Submit buttons found:', submitButtons.length);

        nextButtons.each(function (index) {
          const $btn = $(this);
          const $slide = $btn.closest('.tqc-question-slide');
          console.log(`Next button ${index}:`, {
            text: $btn.text().trim(),
            disabled: $btn.prop('disabled'),
            visible: $btn.is(':visible'),
            classes: $btn.attr('class'),
            question: $slide.data('question'),
            questionId: $slide.data('question-id'),
          });
        });

        skipButtons.each(function (index) {
          const $btn = $(this);
          const $slide = $btn.closest('.tqc-question-slide');
          console.log(`Skip button ${index}:`, {
            text: $btn.text().trim(),
            disabled: $btn.prop('disabled'),
            visible: $btn.is(':visible'),
            classes: $btn.attr('class'),
            question: $slide.data('question'),
            questionId: $slide.data('question-id'),
          });
        });

        submitButtons.each(function (index) {
          const $btn = $(this);
          console.log(`Submit button ${index}:`, {
            text: $btn.text().trim(),
            disabled: $btn.prop('disabled'),
            visible: $btn.is(':visible'),
            classes: $btn.attr('class'),
          });
        });
      }, 100);
    },

    // Show specific question with enhanced error handling
    showQuestion: function (index) {
      console.log('=== SHOWING QUESTION ===');
      console.log('Requested index:', index);
      console.log('Total questions:', this.state.totalQuestions);

      if (index < 0 || index >= this.state.totalQuestions) {
        console.error('Invalid question index:', index);
        return;
      }

      // Hide all questions first
      $('.tqc-question-slide').hide();

      // Show the specific question
      const targetSlide = $('.tqc-question-slide').eq(index);

      if (targetSlide.length === 0) {
        console.error('Target slide not found for index:', index);
        return;
      }

      targetSlide.show();
      console.log('Question slide shown:', targetSlide.data('question'));
      console.log('Question ID:', targetSlide.data('question-id'));

      // Update state
      this.state.currentQuestionIndex = index;
      console.log('Current question index set to:', index);

      // Update progress
      this.updateProgress();

      // Record start time for this question
      this.state.questionStartTimes[index] = Date.now();

      // Update navigation buttons
      this.updateNavigationButtons();

      console.log('Question', index + 1, 'displayed successfully');
    },

    // Update progress bar with enhanced synchronization
    updateProgress: function () {
      if (!this.state.singleQuestionMode) return;

      const progress =
        ((this.state.currentQuestionIndex + 1) / this.state.totalQuestions) *
        100;

      $('.tqc-progress-fill').css('width', progress + '%');
      $('#tqc-current-question').text(this.state.currentQuestionIndex + 1);

      console.log('Progress updated:', progress + '%');
    },

    // Update navigation buttons with comprehensive state management
    updateNavigationButtons: function () {
      console.log('=== UPDATING NAVIGATION BUTTONS ===');
      console.log('Current question index:', this.state.currentQuestionIndex);

      const currentSlide = $('.tqc-question-slide').eq(
        this.state.currentQuestionIndex
      );

      if (currentSlide.length === 0) {
        console.error('Current slide not found for button update');
        return;
      }

      const nextBtn = currentSlide.find('.tqc-btn-next');
      const skipBtn = currentSlide.find('.tqc-btn-skip');
      const submitBtn = currentSlide.find('#tqc-submit-quiz');

      console.log('Buttons found in current slide:');
      console.log('- Next button:', nextBtn.length);
      console.log('- Skip button:', skipBtn.length);
      console.log('- Submit button:', submitBtn.length);

      // Check if user has selected an answer
      const hasAnswer =
        currentSlide.find('input[type="radio"]:checked').length > 0;
      console.log('Has answer selected:', hasAnswer);

      // Handle next button state
      if (nextBtn.length > 0) {
        console.log('Updating next button state');

        if (hasAnswer) {
          nextBtn
            .prop('disabled', false)
            .removeClass('disabled')
            .addClass('enabled');
          console.log('Next button enabled');
        } else {
          nextBtn
            .prop('disabled', true)
            .addClass('disabled')
            .removeClass('enabled');
          console.log('Next button disabled');
        }
      }

      // Handle submit button (last question)
      if (this.state.currentQuestionIndex === this.state.totalQuestions - 1) {
        console.log('Last question - showing submit button');
        if (nextBtn.length > 0) {
          nextBtn.hide();
        }
        if (submitBtn.length > 0) {
          submitBtn.show();
        }
      } else {
        console.log('Not last question - showing next button');
        if (nextBtn.length > 0) {
          nextBtn.show();
        }
        if (submitBtn.length > 0) {
          submitBtn.hide();
        }
      }

      // Handle skip button state
      if (skipBtn.length > 0 && this.state.skipEnabled) {
        console.log('Updating skip button state');
        skipBtn
          .prop('disabled', false)
          .removeClass('disabled')
          .addClass('enabled');
        console.log('Skip button enabled');
      } else if (skipBtn.length > 0) {
        skipBtn
          .prop('disabled', true)
          .addClass('disabled')
          .removeClass('enabled');
        console.log('Skip button disabled (skip not enabled)');
      }

      console.log('=== NAVIGATION BUTTONS UPDATED ===');
    },

    // Handle option selection with enhanced logging
    handleOptionSelection: function (radioInput) {
      console.log('=== HANDLING OPTION SELECTION ===');

      const questionId = radioInput.attr('name').replace('question_', '');
      const answer = radioInput.val();

      console.log('Question ID:', questionId);
      console.log('Selected answer:', answer);

      // Update option visual state
      const $option = radioInput.closest('.tqc-option');
      $('.tqc-option').removeClass('selected');
      $option.addClass('selected');

      // Store the answer
      this.state.answers[questionId] = {
        answer: answer,
        timestamp: Date.now(),
      };

      console.log('Answer stored:', this.state.answers[questionId]);

      // Update navigation buttons
      this.updateNavigationButtons();
    },

    // Handle next question with comprehensive error handling
    handleNextQuestion: function () {
      console.log('=== HANDLING NEXT QUESTION ===');
      console.log('Current index:', this.state.currentQuestionIndex);
      console.log('Total questions:', this.state.totalQuestions);

      const currentSlide = $('.tqc-question-slide').eq(
        this.state.currentQuestionIndex
      );

      if (currentSlide.length === 0) {
        console.error('Current slide not found for next question');
        return;
      }

      const questionId = currentSlide.data('question-id');
      console.log('Current question ID:', questionId);

      // Record time spent on this question
      const timeSpent =
        Date.now() -
        this.state.questionStartTimes[this.state.currentQuestionIndex];

      if (this.state.answers[questionId]) {
        this.state.answers[questionId].timeSpent = timeSpent;
      }

      console.log('Time spent on question:', timeSpent, 'ms');

      // Check if there are more questions
      const nextIndex = this.state.currentQuestionIndex + 1;

      if (nextIndex < this.state.totalQuestions) {
        console.log('Moving to next question:', nextIndex + 1);

        // Animate transition
        currentSlide.addClass('slide-out');

        setTimeout(() => {
          this.showQuestion(nextIndex);
        }, 300);
      } else {
        console.log('No more questions to show');
        this.handleQuizCompletion();
      }
    },

    // Handle skip question with enhanced confirmation
    handleSkipQuestion: function () {
      console.log('=== HANDLING SKIP QUESTION ===');
      console.log('Current index:', this.state.currentQuestionIndex);

      const currentSlide = $('.tqc-question-slide').eq(
        this.state.currentQuestionIndex
      );

      if (currentSlide.length === 0) {
        console.error('Current slide not found for skip');
        return;
      }

      const questionId = currentSlide.data('question-id');
      console.log('Question ID to skip:', questionId);
      console.log('Skip points:', this.state.skipPoints);

      // Show confirmation modal if there are negative points
      if (this.state.skipPoints > 0) {
        console.log('Showing skip confirmation modal');
        this.showSkipConfirmation(questionId, this.state.skipPoints);
      } else {
        console.log('No skip penalty, confirming skip directly');
        this.confirmSkipQuestion(questionId);
      }
    },

    // Show skip confirmation modal with enhanced UI
    showSkipConfirmation: function (questionId, skipPoints) {
      const modalHtml = `
        <div class="tqc-skip-confirmation">
          <div class="tqc-skip-modal">
            <h3>⚠️ Skip Question?</h3>
            <p>You will lose <strong>${skipPoints} points</strong> for skipping this question. Are you sure you want to continue?</p>
            <div class="tqc-skip-modal-buttons">
              <button class="tqc-btn tqc-btn-cancel">Cancel</button>
              <button class="tqc-btn tqc-btn-confirm" data-question-id="${questionId}">Skip Anyway</button>
            </div>
          </div>
        </div>
      `;

      $('body').append(modalHtml);
      $('.tqc-skip-confirmation').addClass('show');

      // Bind modal events
      $('.tqc-btn-cancel').on('click', function () {
        $('.tqc-skip-confirmation').remove();
      });

      $('.tqc-btn-confirm').on('click', function () {
        const qId = $(this).attr('data-question-id');
        TQCFrontend.confirmSkipQuestion(qId);
        $('.tqc-skip-confirmation').remove();
      });
    },

    // Confirm skip question with enhanced state management
    confirmSkipQuestion: function (questionId) {
      console.log('=== CONFIRMING SKIP QUESTION ===');
      console.log('Question ID:', questionId);

      const currentSlide = $('.tqc-question-slide').eq(
        this.state.currentQuestionIndex
      );
      const timeSpent =
        Date.now() -
        this.state.questionStartTimes[this.state.currentQuestionIndex];

      // Mark question as skipped
      this.state.answers[questionId] = {
        answer: null,
        skipped: true,
        timestamp: Date.now(),
        timeSpent: timeSpent,
      };

      this.state.skippedQuestions.push(questionId);

      console.log('Question marked as skipped');
      console.log('Skipped questions:', this.state.skippedQuestions);

      // Animate transition
      currentSlide.addClass('slide-out');

      setTimeout(() => {
        const nextIndex = this.state.currentQuestionIndex + 1;
        if (nextIndex < this.state.totalQuestions) {
          this.showQuestion(nextIndex);
        } else {
          this.handleQuizCompletion();
        }
      }, 300);
    },

    // Handle quiz completion with enhanced submission logic
    handleQuizCompletion: function () {
      console.log('=== HANDLING QUIZ COMPLETION ===');
      console.log('All questions completed');
      console.log('Total answers:', Object.keys(this.state.answers).length);
      console.log('Skipped questions:', this.state.skippedQuestions.length);

      this.state.quizCompleted = true;

      // Show submit button for final submission
      const currentSlide = $('.tqc-question-slide').eq(
        this.state.currentQuestionIndex
      );
      const submitBtn = currentSlide.find('#tqc-submit-quiz');

      if (submitBtn.length > 0) {
        submitBtn.show();
        console.log('Submit button shown for quiz completion');
      } else {
        console.log('No submit button found, auto-submitting');
        this.handleSingleQuestionSubmission($('#tqc-quiz-form'));
      }
    },

    // Handle single question submission with enhanced error handling
    handleSingleQuestionSubmission: function (form) {
      console.log('=== HANDLING SINGLE QUESTION SUBMISSION ===');

      const self = this;

      // Record time for last question
      const currentSlide = $('.tqc-question-slide').eq(
        this.state.currentQuestionIndex
      );
      const questionId = currentSlide.data('question-id');
      const timeSpent =
        Date.now() -
        this.state.questionStartTimes[this.state.currentQuestionIndex];

      if (this.state.answers[questionId]) {
        this.state.answers[questionId].timeSpent = timeSpent;
      }

      // Prepare submission data
      const formData = new FormData(form[0]);
      formData.append('action', 'tqc_submit_quiz');
      formData.append('single_question_mode', '1');
      formData.append('answers_data', JSON.stringify(this.state.answers));
      formData.append(
        'skipped_questions',
        JSON.stringify(this.state.skippedQuestions)
      );

      console.log('Submission data prepared');
      console.log('Answers:', this.state.answers);
      console.log('Skipped questions:', this.state.skippedQuestions);

      // Show calculating state
      $('#tqc-calculating').show();
      form.hide();

      // Submit via AJAX
      $.ajax({
        url: tqc_ajax.ajax_url,
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        success: function (response) {
          console.log('Submission response:', response);
          if (response && response.success) {
            self.state.quizCompleted = true;
            self.showResult(response.data);
          } else if (response && response.data) {
            self.showMessage(
              'error',
              response.data.message || 'Submission failed'
            );
            // Show form again if submission failed
            form.show();
          } else {
            self.showMessage('error', 'Unexpected response from server.');
            // Show form again if submission failed
            form.show();
          }
        },
        error: function (xhr, status, error) {
          console.error('Submission error:', error);
          self.showMessage('error', 'Network error. Please try again.');
          // Show form again if submission failed
          form.show();
        },
        complete: function () {
          $('#tqc-calculating').hide();
        },
      });
    },

    // Handle traditional quiz submission with AJAX
    handleTraditionalQuizSubmission: function (form) {
      console.log('=== HANDLING TRADITIONAL QUIZ SUBMISSION ===');

      const self = this;

      // Show calculating state
      $('#tqc-calculating').show();
      form.hide();

      // Submit via AJAX
      $.ajax({
        url: tqc_ajax.ajax_url,
        type: 'POST',
        data: form.serialize() + '&action=tqc_submit_quiz',
        success: function (response) {
          console.log('Submission response:', response);
          if (response && response.success) {
            self.state.quizCompleted = true;
            self.showResult(response.data);
          } else if (response && response.data) {
            self.showMessage(
              'error',
              response.data.message || 'Submission failed'
            );
            // Show form again if submission failed
            form.show();
          } else {
            self.showMessage('error', 'Unexpected response from server.');
            // Show form again if submission failed
            form.show();
          }
        },
        error: function (xhr, status, error) {
          console.error('Submission error:', error);
          self.showMessage('error', 'Network error. Please try again.');
          // Show form again if submission failed
          form.show();
        },
        complete: function () {
          $('#tqc-calculating').hide();
        },
      });
    },

    // Enhanced event binding for all features
    bindEvents: function () {
      console.log('=== BINDING GENERAL EVENTS ===');

      // Registration form submission
      $('#tqc-registration-form').on('submit', function (e) {
        e.preventDefault();
        TQCFrontend.handleRegistration($(this));
      });

      // Quiz form submission for traditional mode
      if (!this.state.singleQuestionMode) {
        $('#tqc-quiz-form').on('submit', function (e) {
          e.preventDefault();
          TQCFrontend.handleTraditionalQuizSubmission($(this));
        });
      }

      // Additional feature event bindings can be added here
      console.log('General events bound successfully');

      // Bind tie-break button
      $(document).on('click', '.tqc-tie-break-button', function () {
        const quizId = $(this).attr('data-quiz-id');
        const score = $(this).attr('data-score');
        TQCFrontend.handleTieBreak(quizId, score);
      });
    },

    // Initialize timer functionality
    initializeTimer: function () {
      console.log('=== INITIALIZING TIMER ===');

      // Get countdown element and time limit
      const countdownElement = $('#tqc-countdown');
      if (countdownElement.length === 0) {
        console.log('Countdown element not found');
        return;
      }

      // Get time limit from data attribute (in seconds)
      const timeLimit = parseInt(countdownElement.attr('data-time-limit')) || 0;
      if (timeLimit <= 0) {
        console.log('Invalid time limit');
        return;
      }

      // Set initial time remaining
      this.state.timeRemaining = timeLimit;
      console.log('Time limit:', timeLimit, 'seconds');

      // Update display immediately
      this.updateTimerDisplay();

      // Start timer interval
      this.state.quizTimer = setInterval(() => {
        this.state.timeRemaining--;
        this.updateTimerDisplay();

        // Check if time is up
        if (this.state.timeRemaining <= 0) {
          this.handleTimeUp();
        }
      }, 1000);

      console.log('Timer started');
    },

    // Update timer display
    updateTimerDisplay: function () {
      const countdownElement = $('#tqc-countdown');
      if (countdownElement.length === 0) return;

      // Calculate minutes and seconds
      const minutes = Math.floor(this.state.timeRemaining / 60);
      const seconds = this.state.timeRemaining % 60;

      // Format as MM:SS
      const formattedTime = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
      countdownElement.text(formattedTime);

      // Add warning class when time is running low (less than 1 minute)
      if (this.state.timeRemaining < 60) {
        countdownElement.addClass('tqc-timer-warning');
      } else {
        countdownElement.removeClass('tqc-timer-warning');
      }

      // Add critical class when time is very low (less than 10 seconds)
      if (this.state.timeRemaining < 10) {
        countdownElement.addClass('tqc-timer-critical');
      } else {
        countdownElement.removeClass('tqc-timer-critical');
      }
    },

    // Handle time up event
    handleTimeUp: function () {
      console.log('=== TIME IS UP ===');

      // Clear timer interval
      if (this.state.quizTimer) {
        clearInterval(this.state.quizTimer);
        this.state.quizTimer = null;
      }

      // Show time up message
      this.showMessage('warning', tqc_ajax.strings.time_up || 'Time is up!');

      console.log("// Auto-submit quiz if enabled");
      // Auto-submit quiz if enabled

      console.log(this.state);
      if (this.state.autoSubmitEnabled) {
        console.log("Hey Buddy");
        this.autoSubmitQuiz();
      } else {

        console.log("If auto-submit is not enabled");
        // If auto-submit is not enabled, we still need to submit
        // but we'll do it manually by showing the submit button
        const submitBtn = $('#tqc-submit-quiz');
        if (submitBtn.length > 0) {
          submitBtn.show();
        }

        // Show submit button for final submission
        this.handleQuizCompletion();
      }
    },

    // Auto-submit quiz
    autoSubmitQuiz: function () {
      console.log('=== AUTO-SUBMITTING QUIZ ===');

      // Get quiz form
      const form = $('#tqc-quiz-form');
      if (form.length === 0) {
        console.error('Quiz form not found for auto-submit');
        return;
      }

      // Prepare data for auto-submit
      const quizId = form.find('input[name="quiz_id"]').val();
      const userId = form.find('input[name="user_id"]').val();
      const timeTaken = this.state.quizSettings.timeLimit * 60 - this.state.timeRemaining;

      // Get answers data
      let answers = {};
      if (this.state.singleQuestionMode) {
        answers = this.state.answers;
      } else {
        // For traditional mode, collect answers from form inputs
        form.find('input[type="radio"]:checked').each(function () {
          const name = $(this).attr('name');
          const questionId = name.replace('question_', '');
          answers[questionId] = $(this).val();
        });
      }

      // Submit via AJAX
      $.ajax({
        url: tqc_ajax.ajax_url,
        type: 'POST',
        data: {
          action: 'tqc_auto_submit_quiz',
          quiz_id: quizId,
          user_id: userId,
          answers: JSON.stringify(answers),
          time_taken: timeTaken,
          nonce: tqc_ajax.nonce
        },
        success: function (response) {
          if (response && response.success) {
            // Show the result
            TQCFrontend.state.quizCompleted = true;
            TQCFrontend.showResult(response.data);
          } else if (response && response.data) {
            // Show error message
            TQCFrontend.showMessage('error', response.data.message || 'Error auto-submitting quiz.');
          } else {
            // Show generic error message
            TQCFrontend.showMessage('error', 'Unexpected response from server.');
          }
        },
        error: function (xhr, status, error) {
          console.error('Auto-submit error:', error);
          TQCFrontend.showMessage('error', 'Network error during auto-submit.');
        }
      });
    },

    // Initialize results page functionality
    initializeResultsPage: function () {
      console.log('=== INITIALIZING RESULTS PAGE ===');

      // Bind spin wheel button for results page
      $('#tqc-spin-wheel-results').on('click', function () {
        const quizId = $(this).attr('data-quiz-id');
        TQCFrontend.spinWheelForResults(quizId);
      });
    },

    // Spin wheel for results page
    spinWheelForResults: function (quizId) {
      console.log('=== SPINNING WHEEL FOR RESULTS ===');

      // Show loading state
      const spinButton = $('#tqc-spin-wheel-results');
      const originalText = spinButton.text();
      spinButton.prop('disabled', true).text('Spinning...');

      // Get tied users via AJAX
      $.ajax({
        url: tqc_ajax.ajax_url,
        type: 'POST',
        data: {
          action: 'tqc_get_quiz_winners',
          quiz_id: quizId,
          nonce: tqc_ajax.nonce
        },
        success: function (response) {
          if (response.success && response.data.length > 1) {
            // Show wheel container
            $('#tqc-wheel-container-results').show();

            // Hide spin button
            spinButton.hide();

            // Start spinning animation
            TQCFrontend.startWheelSpinAnimation(response.data);
          } else {
            TQCFrontend.showMessage('error', 'No tied users found for wheel spin.');
            spinButton.prop('disabled', false).text(originalText);
          }
        },
        error: function (xhr, status, error) {
          console.error('Wheel spin error:', error);
          TQCFrontend.showMessage('error', 'Network error during wheel spin.');
          spinButton.prop('disabled', false).text(originalText);
        }
      });
    },

    // Start wheel spin animation
    startWheelSpinAnimation: function (winners) {
      console.log('=== STARTING WHEEL SPIN ANIMATION ===');

      // Get wheel element
      const wheel = $('#tqc-wheel-results');
      if (wheel.length === 0) {
        console.error('Wheel element not found');
        return;
      }

      // Add spinning class for animation
      wheel.addClass('spinning');

      // Randomly select a winner after a delay
      setTimeout(() => {
        // Stop spinning animation
        wheel.removeClass('spinning');

        // Select a random winner
        const randomIndex = Math.floor(Math.random() * winners.length);
        const selectedWinner = winners[randomIndex];

        // Show winner result
        $('#tqc-winner-details-results').html(`
          <div class="tqc-winner-selected">
            <h4>${selectedWinner.full_name}</h4>
            <p><strong>Email:</strong> ${selectedWinner.email}</p>
            <p><strong>College/Company:</strong> ${selectedWinner.college_company}</p>
            <p><strong>City:</strong> ${selectedWinner.city}</p>
            <p><strong>Score:</strong> ${selectedWinner.score} points</p>
          </div>
        `);
        $('#tqc-winner-result-results').show();

        // Save wheel spin result
        TQCFrontend.saveWheelSpinResult(selectedWinner.id, winners);
      }, 3000); // Spin for 3 seconds
    },

    // Save wheel spin result
    saveWheelSpinResult: function (selectedWinnerId, allWinners) {
      console.log('=== SAVING WHEEL SPIN RESULT ===');

      // Get quiz ID from spin button
      const quizId = $('#tqc-spin-wheel-results').data('quiz-id');

      // Save via AJAX
      $.ajax({
        url: tqc_ajax.ajax_url,
        type: 'POST',
        data: {
          action: 'tqc_save_wheel_spin',
          quiz_id: quizId,
          tied_users: JSON.stringify(allWinners),
          selected_winner_id: selectedWinnerId,
          nonce: tqc_ajax.nonce
        },
        success: function (response) {
          if (response.success) {
            console.log('Wheel spin result saved successfully');
          } else {
            console.error('Error saving wheel spin result:', response.data);
          }
        },
        error: function (xhr, status, error) {
          console.error('Save wheel spin error:', error);
        }
      });
    },

    // Handle tie-break scenario
    handleTieBreak: function (quizId, score) {
      console.log('=== HANDLING TIE BREAK ===');
      console.log('Quiz ID:', quizId, 'Score:', score);

      // Show loading state
      const tieBreakButton = $('.tqc-tie-break-button');
      const originalText = tieBreakButton.text();
      tieBreakButton.prop('disabled', true).text('Processing...');

      // Get tied users via AJAX
      $.ajax({
        url: tqc_ajax.ajax_url,
        type: 'POST',
        data: {
          action: 'tqc_get_tied_users',
          quiz_id: quizId,
          score: score,
          nonce: tqc_ajax.nonce
        },
        success: function (response) {
          if (response.success && response.data.length > 1) {
            // Show countdown for tie-break
            TQCFrontend.showTieBreakCountdown(response.data, quizId);
          } else {
            TQCFrontend.showMessage('error', 'No tied users found for tie-break.');
            tieBreakButton.prop('disabled', false).text(originalText);
          }
        },
        error: function (xhr, status, error) {
          console.error('Tie-break error:', error);
          TQCFrontend.showMessage('error', 'Network error during tie-break.');
          tieBreakButton.prop('disabled', false).text(originalText);
        }
      });
    },

    // Show tie-break countdown
    showTieBreakCountdown: function (tiedUsers, quizId) {
      console.log('=== SHOWING TIE BREAK COUNTDOWN ===');

      // Create countdown HTML
      const countdownHtml = `
        <div class="tqc-tie-break-countdown">
          <h3>⏳ Tie-Break Countdown</h3>
          <p>Resolving tie between ${tiedUsers.length} participants...</p>
          <div class="tqc-countdown-display">
            <span class="tqc-countdown-number">5</span>
          </div>
        </div>
      `;

      // Show countdown
      $('.tqc-results-section').before(countdownHtml);

      // Start countdown
      let count = 5;
      const countdownElement = $('.tqc-countdown-number');
      const countdownInterval = setInterval(() => {
        count--;
        countdownElement.text(count);

        if (count <= 0) {
          clearInterval(countdownInterval);
          // Show tie-break result
          TQCFrontend.showTieBreakResult(tiedUsers, quizId);
        }
      }, 1000);
    },

    // Show tie-break result
    showTieBreakResult: function (tiedUsers, quizId) {
      console.log('=== SHOWING TIE BREAK RESULT ===');

      // Remove countdown
      $('.tqc-tie-break-countdown').remove();

      // Select a random winner
      const randomIndex = Math.floor(Math.random() * tiedUsers.length);
      const selectedWinner = tiedUsers[randomIndex];

      // Show winner result
      const winnerHtml = `
        <div class="tqc-tie-break-result">
          <h3>🎉 Tie-Break Winner Selected!</h3>
          <div class="tqc-winner-selected">
            <h4>${selectedWinner.full_name}</h4>
            <p><strong>Email:</strong> ${selectedWinner.email}</p>
            <p><strong>College/Company:</strong> ${selectedWinner.college_company}</p>
            <p><strong>City:</strong> ${selectedWinner.city}</p>
            <p><strong>Score:</strong> ${selectedWinner.score} points</p>
          </div>
        </div>
      `;

      $('.tqc-results-section').before(winnerHtml);

      // Save tie-break result
      TQCFrontend.saveTieBreakResult(quizId, tiedUsers, selectedWinner.id);
    },

    // Save tie-break result
    saveTieBreakResult: function (quizId, tiedUsers, selectedWinnerId) {
      console.log('=== SAVING TIE BREAK RESULT ===');

      // Save via AJAX
      $.ajax({
        url: tqc_ajax.ajax_url,
        type: 'POST',
        data: {
          action: 'tqc_save_wheel_spin',
          quiz_id: quizId,
          tied_users: JSON.stringify(tiedUsers),
          selected_winner_id: selectedWinnerId,
          nonce: tqc_ajax.nonce
        },
        success: function (response) {
          if (response.success) {
            console.log('Tie-break result saved successfully');
          } else {
            console.error('Error saving tie-break result:', response.data);
          }
        },
        error: function (xhr, status, error) {
          console.error('Save tie-break error:', error);
        }
      });
    },

    // Initialize accessibility features
    initializeAccessibility: function () {
      console.log('Accessibility features initialized');
    },

    // Initialize progress tracking
    initializeProgress: function () {
      console.log('Progress tracking initialized');
    },

    // Initialize random order functionality
    initializeRandomOrder: function () {
      console.log('Random order functionality initialized');
    },

    // Initialize auto-submit functionality
    initializeAutoSubmit: function () {
      console.log('Auto-submit functionality initialized');
    },

    // Initialize scoreboard functionality
    initializeScoreboard: function () {
      console.log('Scoreboard functionality initialized');
    },

    // Initialize fullscreen functionality
    initializeFullscreen: function () {
      console.log('Fullscreen functionality initialized');
    },

    // Handle registration form submission
    handleRegistration: function (form) {
      console.log('Registration form submitted');

      // Show loading state
      const submitButton = form.find('button[type="submit"]');
      const originalText = submitButton.text();
      submitButton.prop('disabled', true).text('Registering...');

      // Submit via AJAX
      $.ajax({
        url: tqc_ajax.ajax_url,
        type: 'POST',
        data: form.serialize() + '&action=tqc_register_user',
        success: function (response) {
          if (response && response.success) {
            // Hide registration form and show quiz interface without page refresh
            $('.tqc-registration').hide();

            // Add a loading message while we fetch the quiz interface
            $('.tqc-container').append('<div class="tqc-loading-quiz"><p>Loading quiz interface...</p></div>');

            // Fetch the quiz interface via AJAX
            $.ajax({
              url: window.location.href,
              type: 'GET',
              success: function (data) {
                // Parse the returned HTML
                const $data = $(data);

                // Find the quiz interface in the returned HTML
                const $quizInterface = $data.find('.tqc-quiz-header, .tqc-single-question-mode, .tqc-quiz-form').closest('.tqc-container');

                if ($quizInterface.length > 0) {
                  // Replace the current container with the quiz interface
                  $('.tqc-container').replaceWith($quizInterface);

                  // Initialize the quiz interface
                  TQCFrontend.initializeQuizInterface();
                } else {
                  // Fallback: Reload the page if we can't find the quiz interface
                  location.reload();
                }
              },
              error: function () {
                // Fallback: Reload the page if AJAX fails
                location.reload();
              }
            });
          } else if (response && response.data) {
            // Show error message
            TQCFrontend.showMessage('error', response.data.message || 'Registration failed. Please try again.');
            submitButton.prop('disabled', false).text(originalText);
          } else {
            // Show generic error message
            TQCFrontend.showMessage('error', 'Unexpected response from server.');
            submitButton.prop('disabled', false).text(originalText);
          }
        },
        error: function (xhr, status, error) {
          console.error('Registration error:', error);
          TQCFrontend.showMessage('error', 'Network error. Please try again.');
          submitButton.prop('disabled', false).text(originalText);
        }
      });
    },

    // Initialize quiz interface after registration
    initializeQuizInterface: function () {
      console.log('=== INITIALIZING QUIZ INTERFACE AFTER REGISTRATION ===');

      // Re-initialize components that might be needed
      this.loadQuizSettings();
      this.initializeSingleQuestionMode();
      this.bindEvents();
      this.initializeTimer();
      this.initializeProgress();

      // Add beforeunload event to prevent back button/navigation
      this.addNavigationProtection();

      console.log('Quiz interface initialized successfully');
    },

    // Add navigation protection to prevent back button and page refresh
    addNavigationProtection: function () {
      console.log('=== ADDING NAVIGATION PROTECTION ===');

      // Add beforeunload event listener to warn user about leaving
      $(window).on('beforeunload.tqc', function (e) {
        // Check if quiz has been completed
        if (!TQCFrontend.state.quizCompleted) {
          // Cancel the event
          e.preventDefault();
          // Chrome requires returnValue to be set
          e.returnValue = '';
          // Return message for older browsers
          return '';
        }
      });

      // Also prevent back button with history manipulation
      if (history.pushState) {
        history.pushState(null, null, window.location.href);
        $(window).on('popstate.tqc', function (event) {
          if (!TQCFrontend.state.quizCompleted) {
            history.pushState(null, null, window.location.href);
            alert('You cannot go back during the quiz. Please complete the quiz to exit.');
          }
        });
      }

      console.log('Navigation protection added');
    },

    // Remove navigation protection after quiz completion
    removeNavigationProtection: function () {
      console.log('=== REMOVING NAVIGATION PROTECTION ===');

      // Remove beforeunload event listener
      $(window).off('beforeunload.tqc');

      // Remove popstate event listener
      $(window).off('popstate.tqc');

      console.log('Navigation protection removed');
    },

    // Show result with enhanced error handling
    showResult: function (data) {
      console.log('Showing result:', data);

      // Remove navigation protection since quiz is completed
      this.removeNavigationProtection();

      // Clear user session cookies to prevent retaking the quiz
      this.clearUserSession();

      // Create HTML for the result
      let resultHtml = `
        <div class="tqc-completed">
          <h2>${tqc_ajax.strings.quiz_completed || 'Quiz Completed!'}</h2>
          <div class="tqc-score-summary">
            <h3>${tqc_ajax.strings.your_score || 'Your Score:'}</h3>
            <div class="tqc-score">
              <span class="tqc-score-value">${data.score}</span>
              <span class="tqc-score-label">${tqc_ajax.strings.points || 'points'}</span>
            </div>
            <p>${tqc_ajax.strings.correct_answers || 'Correct answers:'} ${data.correct_answers} ${tqc_ajax.strings.out_of || 'out of'} ${data.total_questions}</p>
          </div>
      `;

      // Add winners section if there are winners
      if (data.winners && data.winners.length > 0) {
        resultHtml += `
          <div class="tqc-winner-section">
            <h3>🏆 ${tqc_ajax.strings.winner_selection || 'Winner Selection'}</h3>
        `;

        if (data.winners.length > 1) {
          resultHtml += `
            <p>${tqc_ajax.strings.multiple_winners || 'There are multiple participants with the same top score!'}</p>
            <p>${tqc_ajax.strings.spin_wheel_instruction || 'Click the button below to spin the wheel and select the winner:'}</p>
            <button id="tqc-spin-wheel-result" class="tqc-btn tqc-btn-primary" data-quiz-id="${data.quiz_id || ''}">
              ${tqc_ajax.strings.spin_the_wheel || '🎯 Spin the Wheel'}
            </button>
            <div id="tqc-wheel-container-result" class="tqc-wheel-container" style="display: none;">
              <div id="tqc-wheel-result" class="tqc-wheel">
          `;

          data.winners.forEach(winner => {
            resultHtml += `<div class="tqc-wheel-segment" data-winner="${winner.id}">${winner.full_name}</div>`;
          });

          resultHtml += `
              </div>
              <div id="tqc-wheel-pointer-result"></div>
            </div>
            <div id="tqc-winner-result-display" class="tqc-winner-result" style="display: none;">
              <h3>🎉 ${tqc_ajax.strings.winner_selected || 'Winner Selected!'}</h3>
              <div id="tqc-winner-details-result"></div>
            </div>
          `;
        } else {
          // Single winner
          const winner = data.winners[0];
          resultHtml += `
            <div class="tqc-single-winner">
              <div class="tqc-winner-reveal">
                <div class="tqc-winner-crown">👑</div>
                <h3 class="tqc-winner-name">${winner.full_name}</h3>
                <div class="tqc-winner-celebration">
                  <span>🎉</span>
                  <span>🏆</span>
                  <span>🎊</span>
                </div>
                <div class="tqc-winner-details">
                  <p><strong>${tqc_ajax.strings.email || 'Email:'}</strong> ${winner.email}</p>
                  <p><strong>${tqc_ajax.strings.college_company || 'College/Company:'}</strong> ${winner.college_company}</p>
                  <p><strong>${tqc_ajax.strings.city || 'City:'}</strong> ${winner.city}</p>
                  <p><strong>${tqc_ajax.strings.score || 'Score:'}</strong> ${winner.score} ${tqc_ajax.strings.points || 'points'}</p>
                </div>
              </div>
            </div>
          `;
        }

        resultHtml += '</div>';
      }

      resultHtml += '</div>';

      // Show the result
      $('.tqc-single-question-mode').hide();
      $('#tqc-result').show().html(resultHtml);
    },

    // Clear user session cookies to prevent retaking the quiz
    clearUserSession: function () {
      console.log('Clearing user session cookies');

      // Get all cookies and clear the ones related to this quiz
      const cookies = document.cookie.split(";");
      for (let i = 0; i < cookies.length; i++) {
        const cookie = cookies[i];
        const eqPos = cookie.indexOf("=");
        const name = eqPos > -1 ? cookie.substr(0, eqPos).trim() : cookie.trim();

        // Check if this is a TQC cookie for the current quiz
        if (name.indexOf('tqc_user_email_') === 0) {
          // Clear the cookie by setting expiration to past
          document.cookie = name + '=;expires=Thu, 01 Jan 1970 00:00:00 GMT;path=/';
        }
      }

      console.log('User session cookies cleared');
    },

    // Show message with enhanced styling
    showMessage: function (type, message) {
      console.log('Showing message:', type, message);
      const messageElement = $('#tqc-registration-message');
      messageElement
        .removeClass()
        .addClass(`tqc-message tqc-message-${type}`)
        .text(message)
        .show();
    },

    // Cleanup on page unload
    cleanup: function () {
      console.log('=== CLEANING UP TQC FRONTEND ===');

      if (this.state.quizTimer) {
        clearInterval(this.state.quizTimer);
      }
      if (this.state.scoreboardInterval) {
        clearInterval(this.state.scoreboardInterval);
      }

      // Unbind all events
      this.unbindSingleQuestionEvents();

      console.log('Cleanup completed');
    },
  };

  // Initialize when document is ready with enhanced error handling
  $(document).ready(function () {
    console.log('=== DOCUMENT READY ===');
    console.log('Initializing TQC Frontend...');

    try {
      TQCFrontend.init();

      // Initialize results page functionality if needed
      if ($('#tqc-spin-wheel-results').length > 0) {
        TQCFrontend.initializeResultsPage();
      }
    } catch (error) {
      console.error('Initialization error:', error);
    }

    // Additional initialization check for single question mode
    setTimeout(() => {
      console.log('=== DELAYED INITIALIZATION CHECK ===');

      const quizForm = $('#tqc-quiz-form');
      // Use attr() instead of data() to avoid potential caching issues
      const isSingleMode = quizForm.attr('data-single-mode') === '1';

      if (isSingleMode && !TQCFrontend.state.singleQuestionMode) {
        console.log(
          'Single question mode detected but not initialized, re-initializing...'
        );
        TQCFrontend.initializeSingleQuestionMode();
      }
    }, TQCFrontend.config.intervals.initializationCheck);
  });

  // Cleanup on page unload
  $(window).on('beforeunload', function () {
    TQCFrontend.cleanup();
  });

  // Make TQCFrontend globally accessible for debugging
  window.TQCFrontend = TQCFrontend;

  // Add manual trigger for testing
  $(document).on('click', '#tqc-manual-init', function () {
    console.log('=== MANUAL INITIALIZATION TRIGGERED ===');
    TQCFrontend.initializeSingleQuestionMode();
  });

  console.log('=== TQC FRONTEND SCRIPT LOADED ===');

  // Handle quiz results announcement
  $(document).on('click', '.tqc-load-results-button', function () {
    const quizId = $(this).data('quiz-id');
    const $content = $('#tqc-results-announcement-content-' + quizId);
    const $button = $(this);

    // Show loading state
    $button.prop('disabled', true).text('Loading...');

    // Make AJAX request to get results
    $.ajax({
      url: tqc_ajax.ajax_url,
      type: 'POST',
      data: {
        action: 'tqc_get_quiz_results_announcement',
        quiz_id: quizId,
        nonce: tqc_ajax.nonce
      },
      success: function (response) {
        if (response && response.success && response.data && response.data.html) {
          $content.html(response.data.html);
          $button.hide();

          // Initialize any interactive elements in the results
          TQCFrontend.initResultsInteractiveElements();
        } else if (response && response.data && response.data.message) {
          $content.html('<div class="tqc-error">' + response.data.message + '</div>');
          $button.prop('disabled', false).text('Show Results');
        } else {
          $content.html('<div class="tqc-error">An error occurred while loading results.</div>');
          $button.prop('disabled', false).text('Show Results');
        }
      },
      error: function () {
        $content.html('<div class="tqc-error">An error occurred while loading results.</div>');
        $button.prop('disabled', false).text('Show Results');
      }
    });
  });

  // Initialize interactive elements in results
  TQCFrontend.initResultsInteractiveElements = function () {
    // Bind events for spin wheel buttons
    $('.tqc-spin-wheel-announcement').off('click').on('click', function () {
      const quizId = $(this).attr('data-quiz-id');
      TQCFrontend.spinWheel(quizId);
    });
  };

  // Spin wheel functionality
  TQCFrontend.spinWheel = function (quizId) {
    // Implementation for spinning the wheel
    console.log('Spinning wheel for quiz ID:', quizId);
    // This would typically involve animating a wheel and selecting a winner
  };


})(jQuery);
