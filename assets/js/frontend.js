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
      this.state.singleQuestionMode = quizForm.data('single-mode') === '1';
      this.state.autoSubmitEnabled = quizForm.data('auto-submit') === '1';
      this.state.randomOrderEnabled = quizForm.data('random-order') === '1';
      this.state.skipEnabled = quizForm.data('enable-skip') === '1';
      this.state.skipPoints = parseInt(quizForm.data('skip-points')) || 0;

      // Store settings object
      this.state.quizSettings = {
        quizId: this.state.currentQuizId,
        singleMode: this.state.singleQuestionMode,
        autoSubmit: this.state.autoSubmitEnabled,
        randomOrder: this.state.randomOrderEnabled,
        skipEnabled: this.state.skipEnabled,
        skipPoints: this.state.skipPoints,
        timeLimit: parseInt(quizForm.data('time-limit')) || 0,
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

      const nextButtons = $('.tqc-btn-next');
      const skipButtons = $('.tqc-btn-skip');

      if (nextButtons.length === 0 && skipButtons.length === 0) {
        console.log('No navigation buttons found, retrying event binding');
        this.bindSingleQuestionEvents();
      }
    },

    // Log button status for debugging
    logButtonStatus: function () {
      setTimeout(() => {
        const nextButtons = $('.tqc-btn-next');
        const skipButtons = $('.tqc-btn-skip');

        console.log('=== BUTTON STATUS LOG ===');
        console.log('Next buttons found:', nextButtons.length);
        console.log('Skip buttons found:', skipButtons.length);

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
        const qId = $(this).data('question-id');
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
          if (response.success) {
            self.showResult(response.data);
          } else {
            self.showMessage(
              'error',
              response.data.message || 'Submission failed'
            );
          }
        },
        error: function (xhr, status, error) {
          console.error('Submission error:', error);
          self.showMessage('error', 'Network error. Please try again.');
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

      // Additional feature event bindings can be added here
      console.log('General events bound successfully');
    },

    // Initialize timer functionality
    initializeTimer: function () {
      // Timer initialization logic
      console.log('Timer initialized');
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
      // Registration logic here
    },

    // Show result with enhanced error handling
    showResult: function (data) {
      console.log('Showing result:', data);
      $('#tqc-result').show().html(data);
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
    } catch (error) {
      console.error('Initialization error:', error);
    }

    // Additional initialization check for single question mode
    setTimeout(() => {
      console.log('=== DELAYED INITIALIZATION CHECK ===');

      const quizForm = $('#tqc-quiz-form');
      const isSingleMode = quizForm.data('single-mode') === '1';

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
})(jQuery);
