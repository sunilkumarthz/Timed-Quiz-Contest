/**
 * Timed Quiz Contest - Admin JavaScript
 * Simplified, clean, and debuggable version
 */

(function ($) {
  'use strict';

  // Debug configuration
  const DEBUG = {
    enabled: true,
    prefix: '[TQC Admin]',
    log: function (message, data = null) {
      if (this.enabled) {
        if (data) {
          console.log(this.prefix, message, data);
        } else {
          console.log(this.prefix, message);
        }
      }
    },
    error: function (message, error = null) {
      if (this.enabled) {
        if (error) {
          console.error(this.prefix, message, error);
        } else {
          console.error(this.prefix, message);
        }
      }
    },
  };

  // Main Admin Controller
  const TQCAdmin = {
    // Configuration
    config: {
      selectors: {
        timeLimit: '#time_limit',
        customTimeLimit: '#custom_time_limit',
        customTimeInput: 'input[name="custom_time_limit"]',
        spinWheelBtn: '#tqc-spin-wheel',
        wheelContainer: '#tqc-wheel-container',
        winnerResult: '#tqc-winner-result',
        modal: '#tqc-add-question-modal',
        modalClose: '.tqc-modal-close',
        addQuestionForm: '#tqc-add-question-form',
      },
      messages: {
        confirmDelete:
          'Are you sure you want to delete this? This action cannot be undone.',
        confirmReset: 'This action cannot be undone. Are you absolutely sure?',
        copySuccess: 'Copied!',
      },
      animation: {
        spinDuration: 4000,
        fadeInDuration: 500,
        fadeOutDuration: 800,
      },
    },

    // State management
    state: {
      isSpinning: false,
      currentSpinData: null,
    },

    // Initialize the admin interface
    init: function () {
      DEBUG.log('Initializing TQC Admin...');

      try {
        this.bindEvents();
        this.initializeFeatures();
        DEBUG.log('TQC Admin initialized successfully');
      } catch (error) {
        DEBUG.error('Failed to initialize TQC Admin', error);
      }
    },

    // Bind all event handlers
    bindEvents: function () {
      DEBUG.log('Binding events...');

      this.bindTimeLimitEvents();
      this.bindWheelEvents();
      this.bindModalEvents();
      this.bindFormEvents();
      this.bindShortcodeEvents();
      this.bindWinnerEvents();
      this.bindMediaUploaderEvents();
      this.bindPrizeImageUploaderEvents();

      DEBUG.log('All events bound successfully');
    },

    // Time limit functionality
    bindTimeLimitEvents: function () {
      DEBUG.log('Binding time limit events...');

      $(this.config.selectors.timeLimit).on('change', function () {
        const selectedValue = $(this).val();
        const customContainer = $(TQCAdmin.config.selectors.customTimeLimit);
        const customInput = $(TQCAdmin.config.selectors.customTimeInput);

        DEBUG.log('Time limit changed to:', selectedValue);

        if (selectedValue === 'custom') {
          customContainer.show();
          customInput.prop('required', true);
          DEBUG.log('Custom time limit enabled');
        } else {
          customContainer.hide();
          customInput.prop('required', false);
          DEBUG.log('Custom time limit disabled');
        }
      });
    },

    // Wheel spinning events
    bindWheelEvents: function () {
      DEBUG.log('Binding wheel events...');

      // Original spin wheel button
      $(this.config.selectors.spinWheelBtn).on('click', function (e) {
        e.preventDefault();
        DEBUG.log('Original spin wheel button clicked');

        if (TQCAdmin.state.isSpinning) {
          DEBUG.log('Wheel is already spinning, ignoring click');
          return;
        }

        TQCAdmin.spinWheel();
      });

      // Tie scenario spin wheel buttons (using event delegation)
      $(document).on('click', '.tqc-spin-wheel-btn', function (e) {
        e.preventDefault();
        DEBUG.log('Tie scenario spin wheel button clicked');

        if (TQCAdmin.state.isSpinning) {
          DEBUG.log('Wheel is already spinning, ignoring click');
          return;
        }

        const button = $(this);
        const rank = button.data('rank');
        const score = button.data('score');
        const usersJson = button.data('users');

        // Parse the JSON data properly
        let users;
        try {
          users =
            typeof usersJson === 'string' ? JSON.parse(usersJson) : usersJson;
        } catch (error) {
          DEBUG.error('Failed to parse users JSON:', error);
          this.showMessage(
            'error',
            'Invalid tie scenario data. Please try again.'
          );
          return;
        }

        DEBUG.log('Tie scenario data:', { rank, score, users });

        TQCAdmin.spinWheelForTie(rank, score, users, button);
      });
    },

    // Modal events
    bindModalEvents: function () {
      DEBUG.log('Binding modal events...');

      const modal = $(this.config.selectors.modal);
      const modalClose = $(this.config.selectors.modalClose);

      // Open modal
      $('.tqc-add-question').on('click', function (e) {
        e.preventDefault();
        const quizId = $(this).data('quiz-id');
        DEBUG.log('Opening modal for quiz ID:', quizId);

        $('#modal_quiz_id').val(quizId);
        modal.show();
      });

      // Close modal
      modalClose.on('click', function () {
        DEBUG.log('Closing modal');
        modal.hide();
      });

      // Close on outside click
      $(window).on('click', function (e) {
        if (e.target === modal[0]) {
          DEBUG.log('Closing modal (outside click)');
          modal.hide();
        }
      });

      // Close on Escape key
      $(document).on('keydown', function (e) {
        if (e.key === 'Escape' && modal.is(':visible')) {
          DEBUG.log('Closing modal (Escape key)');
          modal.hide();
        }
      });
    },

    // Form events
    bindFormEvents: function () {
      DEBUG.log('Binding form events...');

      // Form validation
      $('form').on('submit', function () {
        DEBUG.log('Form submission detected');
        return TQCAdmin.validateForm($(this));
      });

      // Add question form submission
      $(this.config.selectors.addQuestionForm).on('submit', function (e) {
        e.preventDefault();
        DEBUG.log('Add question form submission');
        TQCAdmin.submitQuestionForm($(this));
      });

      // Confirm delete actions
      $('form').on('submit', function () {
        const action = $(this).find('input[name="tqc_action"]').val();
        if (action === 'delete_quiz' || action === 'delete_question') {
          DEBUG.log('Delete action detected:', action);
          return confirm(TQCAdmin.config.messages.confirmDelete);
        }
        return true;
      });
    },

    // Shortcode copy events
    bindShortcodeEvents: function () {
      DEBUG.log('Binding shortcode events...');

      $('.tqc-shortcode').on('click', function () {
        DEBUG.log('Shortcode copy clicked');
        TQCAdmin.copyShortcode($(this));
      });
    },

    // Winner announcement events
    bindWinnerEvents: function () {
      DEBUG.log('Binding winner events...');

      $(document).on('click', '#announce-winners', function () {
        TQCAdmin.announceWinners();
      });
    },

    // Media uploader events
    bindMediaUploaderEvents: function () {
      DEBUG.log('Binding media uploader events...');

      // Quiz logo upload
      $(document).on('click', '#upload-logo-btn', function (e) {
        e.preventDefault();
        TQCAdmin.openMediaUploader('quiz-logo');
      });

      // Quiz logo remove
      $(document).on('click', '#remove-logo-btn', function (e) {
        e.preventDefault();
        TQCAdmin.removeLogo('quiz-logo');
      });

      // Sponsor logo upload (for existing sponsors)
      $(document).on('click', '.upload-sponsor-logo-btn', function (e) {
        e.preventDefault();
        const sponsorIndex = $(this)
          .closest('.sponsor-item')
          .data('sponsor-index');
        TQCAdmin.openMediaUploader('sponsor-logo', sponsorIndex);
      });

      // Sponsor logo remove (for existing sponsors)
      $(document).on('click', '.remove-sponsor-logo-btn', function (e) {
        e.preventDefault();
        const sponsorIndex = $(this)
          .closest('.sponsor-item')
          .data('sponsor-index');
        TQCAdmin.removeLogo('sponsor-logo', sponsorIndex);
      });

      // Add sponsor button
      $(document).on('click', '#add-sponsor-btn', function (e) {
        e.preventDefault();
        TQCAdmin.addSponsor();
      });

      // Remove sponsor button
      $(document).on('click', '.remove-sponsor-btn', function (e) {
        e.preventDefault();
        TQCAdmin.removeSponsor($(this));
      });

      // Update sponsor dropdowns when sponsors change
      $(document).on('input', 'input[name*="sponsor_name"]', function () {
        TQCAdmin.updateSponsorDropdowns();
      });

      DEBUG.log('Media uploader events bound successfully');
    },

    // Initialize additional features
    initializeFeatures: function () {
      DEBUG.log('Initializing additional features...');

      // Add tooltips
      $('.tqc-add-question, .tqc-view-questions').attr(
        'title',
        'Click to manage questions for this quiz'
      );

      // Settings page enhancements
      if ($('.tqc-danger-zone').length) {
        $('.tqc-danger-zone form').on('submit', function () {
          DEBUG.log('Danger zone action detected');
          return confirm(TQCAdmin.config.messages.confirmReset);
        });
      }

      DEBUG.log('Additional features initialized');
    },

    // Spin wheel functionality
    spinWheel: function () {
      DEBUG.log('Starting spin wheel...');

      this.state.isSpinning = true;
      const button = $(this.config.selectors.spinWheelBtn);
      const originalText = button.text();
      button.prop('disabled', true).text('🎲 Spinning...');

      // Show wheel container with fade-in effect
      $(this.config.selectors.wheelContainer).hide().fadeIn(500).show();
      $(this.config.selectors.winnerResult).hide();

      // Get winners data from the page
      const winners = [];
      $('.tqc-wheel-segment').each(function () {
        const winnerId = $(this).data('winner');
        const winnerName = $(this).text().trim();

        // Only add valid winners with both ID and name
        if (winnerId && winnerName) {
          winners.push({
            id: winnerId,
            full_name: winnerName,
          });
        }
      });

      DEBUG.log('Found winners:', winners);

      if (winners.length > 0) {
        this.animateWheel(winners, button, originalText);
      } else {
        this.showMessage(
          'error',
          'No valid winners found. Please check the wheel configuration.'
        );
        button.prop('disabled', false).text(originalText);
        this.state.isSpinning = false;
      }
    },

    // Spin wheel for tie scenarios
    spinWheelForTie: function (rank, score, users, button) {
      DEBUG.log('Starting tie scenario spin wheel...', { rank, score, users });

      // Validate users data
      if (!users || !Array.isArray(users) || users.length === 0) {
        DEBUG.error('Invalid users data:', users);
        this.showMessage(
          'error',
          'Invalid tie scenario data. Please try again.'
        );
        return;
      }

      // Validate each user has required properties
      const validUsers = users.filter(
        (user) => user && user.id && user.full_name
      );
      if (validUsers.length === 0) {
        DEBUG.error('No valid users found in tie scenario:', users);
        this.showMessage('error', 'No valid users found in tie scenario.');
        return;
      }

      this.state.isSpinning = true;
      const originalText = button.text();
      button.prop('disabled', true).text('🎲 Spinning...');

      // First, ensure the wheel container exists
      let wheelContainer = $(this.config.selectors.wheelContainer);
      if (wheelContainer.length === 0) {
        DEBUG.log('Wheel container not found, creating it...');
        $('body').append(
          '<div id="tqc-wheel-container" class="tqc-wheel-container"></div>'
        );
        wheelContainer = $(this.config.selectors.wheelContainer);
      }

      // Ensure the container is visible and positioned properly
      wheelContainer
        .css({
          position: 'fixed',
          top: '50%',
          left: '50%',
          transform: 'translate(-50%, -50%)',
          'z-index': '9999',
          background: 'rgba(0, 0, 0, 0.8)',
          padding: '20px',
          'border-radius': '10px',
          'text-align': 'center',
        })
        .hide()
        .fadeIn(500)
        .show();

      // Now create the wheel content inside the container
      this.createTieWheelContainer(rank, score, validUsers);

      // Small delay to ensure wheel elements are created before animation
      setTimeout(() => {
        this.animateWheel(validUsers, button, originalText, true);
      }, 100);
    },

    // Create tie wheel container
    createTieWheelContainer: function (rank, score, users) {
      DEBUG.log('Creating tie wheel container...', { rank, score, users });

      const wheelContainer = $(this.config.selectors.wheelContainer);
      const numUsers = users.length;

      DEBUG.log('Wheel container details:', {
        numUsers,
        wheelContainer: wheelContainer.length > 0 ? 'Found' : 'Not found',
        selector: this.config.selectors.wheelContainer,
      });

      // The wheel container should always exist at this point since we create it in spinWheelForTie
      if (wheelContainer.length === 0) {
        DEBUG.error('Wheel container not found! This should not happen.');
        return;
      }

      // Generate dynamic colors
      const colors = this.generateWheelColors(numUsers);

      // Create wheel segments
      let wheelHtml = '<div id="tqc-wheel" class="tqc-wheel">';
      users.forEach((user, index) => {
        const angle = (360 / numUsers) * index;
        const nextAngle = (360 / numUsers) * (index + 1);
        const color = colors[index];
        const segmentAngle = 360 / numUsers;
        const textAngle = angle + segmentAngle / 2; // Center text in segment

        DEBUG.log(`Creating segment ${index}:`, {
          user: user.full_name,
          id: user.id,
          angle,
          nextAngle,
          color,
          textAngle,
        });

        wheelHtml += `
            <div class="tqc-wheel-segment"
                 data-winner="${user.id}"
                 style="transform: rotate(${angle}deg); background: conic-gradient(from ${angle}deg, ${color} 0deg, ${color} ${
          nextAngle - angle
        }deg, transparent ${nextAngle - angle}deg, transparent 360deg);">
              <span class="tqc-wheel-text" style="transform: rotate(${textAngle}deg);">${
          user.full_name
        }</span>
            </div>
          `;
      });
      wheelHtml += '</div><div class="tqc-wheel-pointer"></div>';

      // Add close button and winner result container
      wheelHtml += `
        <div id="tqc-winner-result" class="tqc-winner-result" style="display: none;">
          <div id="tqc-winner-details"></div>
        </div>
        <button class="tqc-modal-close" style="position: absolute; top: 10px; right: 10px; background: none; border: none; color: white; font-size: 20px; cursor: pointer;">×</button>
      `;

      wheelContainer.html(wheelHtml);

      // Bind close button event
      wheelContainer.find('.tqc-modal-close').on('click', function () {
        wheelContainer.fadeOut(500);
        TQCAdmin.state.isSpinning = false;
        // Re-enable any disabled spin wheel buttons
        $('.tqc-spin-wheel-btn')
          .prop('disabled', false)
          .text('🎲 Spin the Wheel');
      });

      DEBUG.log('Wheel HTML created and inserted');

      // Verify the wheel was created
      setTimeout(() => {
        const createdWheel = $('#tqc-wheel');
        const createdSegments = $('.tqc-wheel-segment');
        DEBUG.log('Wheel creation verification:', {
          wheelFound: createdWheel.length > 0,
          segmentsFound: createdSegments.length,
          expectedSegments: numUsers,
        });

        if (createdWheel.length === 0 || createdSegments.length !== numUsers) {
          DEBUG.error('Wheel creation failed:', {
            wheelFound: createdWheel.length > 0,
            segmentsFound: createdSegments.length,
            expectedSegments: numUsers,
          });
        }
      }, 100);
    },

    // Generate wheel colors
    generateWheelColors: function (numUsers) {
      const colors = [
        '#3498db',
        '#e74c3c',
        '#2ecc71',
        '#f39c12',
        '#9b59b6',
        '#1abc9c',
        '#e67e22',
        '#34495e',
        '#16a085',
        '#c0392b',
      ];

      const result = [];
      for (let i = 0; i < numUsers; i++) {
        result.push(colors[i % colors.length]);
      }

      return result;
    },

    // Animate the wheel
    animateWheel: function (
      winners,
      button,
      originalText,
      isTieScenario = false
    ) {
      DEBUG.log('Animating wheel...', { winners, isTieScenario });

      const wheel = $('#tqc-wheel');
      const segments = $('.tqc-wheel-segment');
      const numSegments = segments.length;

      DEBUG.log('Wheel elements found:', {
        wheel: wheel.length > 0 ? 'Found' : 'Not found',
        segments: segments.length,
        numSegments,
        winnersLength: winners.length,
      });

      // Check if we have valid wheel elements
      if (wheel.length === 0 || segments.length === 0) {
        DEBUG.error('Wheel or segments not found. Cannot animate.');
        this.showMessage(
          'error',
          'Wheel elements not found. Please try again.'
        );
        this.state.isSpinning = false;
        button.prop('disabled', false).text(originalText);
        return;
      }

      // Calculate random rotation with dramatic effect
      const baseRotations = 5 + Math.random() * 3;
      const randomSegment = Math.random() * 360;
      const totalRotation = baseRotations * 360 + randomSegment;

      DEBUG.log('Rotation calculation:', {
        baseRotations,
        randomSegment,
        totalRotation,
      });

      // Add spinning class for CSS animation
      wheel.addClass('tqc-wheel-spinning');

      // Animate wheel with easing
      wheel.css({
        transform: `rotate(${totalRotation}deg)`,
        transition: 'transform 4s cubic-bezier(0.25, 0.46, 0.45, 0.94)',
      });

      // Calculate winner after animation
      setTimeout(() => {
        const finalRotation = totalRotation % 360;
        const segmentAngle = 360 / numSegments;

        // Calculate which segment the pointer is pointing to
        // The pointer is at the top (0 degrees), so we need to calculate which segment it points to
        const normalizedRotation = (360 - finalRotation) % 360; // Invert rotation since wheel spins clockwise
        const selectedSegmentIndex = Math.floor(
          normalizedRotation / segmentAngle
        );
        const safeIndex = selectedSegmentIndex % numSegments; // Ensure index is within bounds

        // Get the winner from the segments array
        const selectedSegment = segments.eq(safeIndex);
        const winnerId = selectedSegment.data('winner');

        DEBUG.log('Segment selection details:', {
          safeIndex,
          selectedSegment: selectedSegment.length > 0 ? 'Found' : 'Not found',
          winnerId,
          segmentsData: segments
            .map(function () {
              return $(this).data('winner');
            })
            .get(),
        });

        // Find the winner in our winners array
        const selectedWinner = winners.find((winner) => winner.id == winnerId);

        DEBUG.log('Winner lookup:', {
          winnerId,
          winnersIds: winners.map((w) => w.id),
          selectedWinner: selectedWinner
            ? selectedWinner.full_name
            : 'Not found',
        });

        DEBUG.log('Winner calculation:', {
          finalRotation,
          normalizedRotation,
          segmentAngle,
          selectedSegmentIndex,
          safeIndex,
          numSegments,
          winners: winners.length,
          winnerId,
          selectedWinner: selectedWinner
            ? selectedWinner.full_name
            : 'undefined',
        });

        DEBUG.log('Selected winner details:', {
          safeIndex,
          selectedWinner,
          hasFullName: selectedWinner ? !!selectedWinner.full_name : false,
        });

        // Validate that we have a valid winner
        if (selectedWinner && selectedWinner.full_name) {
          this.showWinnerResult(selectedWinner, isTieScenario);
          DEBUG.log('Wheel animation completed, winner:', selectedWinner);
        } else {
          DEBUG.error('Invalid winner selected:', selectedWinner);

          // Fallback: try to select a random winner from the available winners
          if (winners.length > 0) {
            const fallbackWinner =
              winners[Math.floor(Math.random() * winners.length)];
            DEBUG.log('Using fallback winner selection:', fallbackWinner);
            this.showWinnerResult(fallbackWinner, isTieScenario);
          } else {
            this.showMessage(
              'error',
              'Unable to determine winner. Please try again.'
            );
          }
        }

        this.state.isSpinning = false;

        // Remove spinning effects
        wheel.removeClass('tqc-wheel-spinning');

        // Re-enable button
        button.prop('disabled', false).text(originalText);
      }, this.config.animation.spinDuration);
    },

    // Show winner result
    showWinnerResult: function (winner, isTieScenario = false) {
      DEBUG.log('Showing winner result:', winner);

      // Validate winner object
      if (!winner || !winner.full_name) {
        DEBUG.error('Invalid winner object:', winner);
        this.showMessage('error', 'Invalid winner data. Please try again.');
        return;
      }

      let resultHtml = '';

      if (isTieScenario) {
        resultHtml = `
          <div class="tqc-winner-reveal" style="background: white; padding: 20px; border-radius: 10px; margin-top: 20px;">
            <div class="tqc-winner-crown" style="font-size: 40px; margin-bottom: 10px;">👑</div>
            <h3 class="tqc-winner-name" style="color: #2c3e50; margin: 10px 0; font-size: 24px;">${
              winner.full_name
            }</h3>
            <div class="tqc-winner-celebration" style="margin: 15px 0;">
              <span style="font-size: 30px; margin: 0 5px;">🎉</span>
              <span style="font-size: 30px; margin: 0 5px;">🏆</span>
              <span style="font-size: 30px; margin: 0 5px;">🎊</span>
            </div>
            <p class="tqc-winner-message" style="color: #27ae60; font-size: 18px; font-weight: bold;">
              <strong>Congratulations! ${
                winner.full_name
              } wins the tie!</strong>
            </p>
            ${
              winner.college_company
                ? `<p style="color: #7f8c8d; margin-top: 10px;"><strong>College/Company:</strong> ${winner.college_company}</p>`
                : ''
            }
            ${
              winner.email
                ? `<p style="color: #7f8c8d;"><strong>Email:</strong> ${winner.email}</p>`
                : ''
            }
          </div>
        `;
      } else {
        resultHtml = `
          <div class="tqc-winner-reveal" style="background: white; padding: 20px; border-radius: 10px; margin-top: 20px;">
            <div class="tqc-winner-crown" style="font-size: 40px; margin-bottom: 10px;">👑</div>
            <h3 class="tqc-winner-name" style="color: #2c3e50; margin: 10px 0; font-size: 24px;">${
              winner.full_name
            }</h3>
            <div class="tqc-winner-celebration" style="margin: 15px 0;">
              <span style="font-size: 30px; margin: 0 5px;">🎉</span>
              <span style="font-size: 30px; margin: 0 5px;">🏆</span>
              <span style="font-size: 30px; margin: 0 5px;">🎊</span>
            </div>
            <p class="tqc-winner-message" style="color: #27ae60; font-size: 18px; font-weight: bold;">
              <strong>Congratulations! ${
                winner.full_name
              } is the winner!</strong>
            </p>
            ${
              winner.college_company
                ? `<p style="color: #7f8c8d; margin-top: 10px;"><strong>College/Company:</strong> ${winner.college_company}</p>`
                : ''
            }
            ${
              winner.email
                ? `<p style="color: #7f8c8d;"><strong>Email:</strong> ${winner.email}</p>`
                : ''
            }
          </div>
        `;
      }

      $('#tqc-winner-details').html(resultHtml);

      // Show winner result with dramatic animation
      const winnerResult = $('#tqc-winner-result');
      winnerResult.hide().fadeIn(800).addClass('tqc-winner-popup');
    },

    // Submit question form
    submitQuestionForm: function (form) {
      DEBUG.log('Submitting question form...');

      const formData = new FormData(form[0]);

      $.ajax({
        url: ajaxurl,
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        success: function (response) {
          DEBUG.log('Question form submission response:', response);

          if (response.success) {
            TQCAdmin.showMessage('success', 'Question added successfully!');
            $(TQCAdmin.config.selectors.modal).hide();
            // Reload the page to show the new question
            location.reload();
          } else {
            TQCAdmin.showMessage(
              'error',
              response.data || 'Failed to add question.'
            );
          }
        },
        error: function (xhr, status, error) {
          DEBUG.error('Question form submission error:', error);
          TQCAdmin.showMessage(
            'error',
            'An error occurred while adding the question.'
          );
        },
      });
    },

    // Validate form
    validateForm: function (form) {
      DEBUG.log('Validating form...');

      let isValid = true;
      const errors = [];

      // Check required fields
      form.find('[required]').each(function () {
        const field = $(this);
        const value = field.val().trim();

        if (!value) {
          isValid = false;
          errors.push(`${field.attr('name')} is required`);
          field.addClass('tqc-error');
        } else {
          field.removeClass('tqc-error');
        }
      });

      // Check email format if email field exists
      const emailField = form.find('input[type="email"]');
      if (emailField.length && emailField.val()) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(emailField.val())) {
          isValid = false;
          errors.push('Please enter a valid email address');
          emailField.addClass('tqc-error');
        }
      }

      // Show errors if any
      if (!isValid) {
        this.showMessage(
          'error',
          'Please fix the following errors: ' + errors.join(', ')
        );
      }

      return isValid;
    },

    // Copy shortcode
    copyShortcode: function (element) {
      DEBUG.log('Copying shortcode...');

      const shortcode = element.text();

      // Use modern clipboard API if available
      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard
          .writeText(shortcode)
          .then(() => {
            this.showCopyFeedback(element);
          })
          .catch((err) => {
            DEBUG.error('Clipboard API error:', err);
            this.fallbackCopy(shortcode, element);
          });
      } else {
        this.fallbackCopy(shortcode, element);
      }
    },

    // Fallback copy method
    fallbackCopy: function (text, element) {
      DEBUG.log('Using fallback copy method...');

      const textArea = document.createElement('textarea');
      textArea.value = text;
      textArea.style.position = 'fixed';
      textArea.style.left = '-999999px';
      textArea.style.top = '-999999px';
      document.body.appendChild(textArea);
      textArea.focus();
      textArea.select();

      try {
        document.execCommand('copy');
        this.showCopyFeedback(element);
      } catch (err) {
        DEBUG.error('Fallback copy error:', err);
        this.showMessage('error', 'Failed to copy shortcode');
      }

      document.body.removeChild(textArea);
    },

    // Show copy feedback
    showCopyFeedback: function (element) {
      const originalText = element.text();
      element.text(this.config.messages.copySuccess);
      element.addClass('tqc-copied');

      setTimeout(() => {
        element.text(originalText);
        element.removeClass('tqc-copied');
      }, 2000);
    },

    // Show message
    showMessage: function (type, message) {
      DEBUG.log(`Showing ${type} message:`, message);

      const messageClass = type === 'success' ? 'tqc-success' : 'tqc-error';
      const messageHtml = `<div class="tqc-message ${messageClass}">${message}</div>`;

      // Remove existing messages
      $('.tqc-message').remove();

      // Add new message
      $('body').append(messageHtml);

      // Auto-remove after 5 seconds
      setTimeout(() => {
        $('.tqc-message').fadeOut(500, function () {
          $(this).remove();
        });
      }, 5000);
    },

    // Media uploader functionality
    openMediaUploader: function (type, sponsorIndex = null) {
      DEBUG.log('Opening media uploader:', { type, sponsorIndex });

      // Check if wp.media is available
      if (typeof wp === 'undefined' || typeof wp.media === 'undefined') {
        DEBUG.error('WordPress media uploader not available');
        this.showMessage(
          'error',
          'Media uploader not available. Please refresh the page and try again.'
        );
        return;
      }

      // Create media frame
      const frame = wp.media({
        title:
          type === 'quiz-logo' ? 'Choose Quiz Logo' : 'Choose Sponsor Logo',
        button: {
          text: 'Use this image',
        },
        multiple: false,
      });

      // When image selected
      frame.on('select', () => {
        const attachment = frame.state().get('selection').first().toJSON();
        DEBUG.log('Selected attachment:', attachment);

        if (type === 'quiz-logo') {
          this.setQuizLogo(attachment);
        } else if (type === 'sponsor-logo') {
          this.setSponsorLogo(attachment, sponsorIndex);
        }
      });

      // Open the uploader
      frame.open();
    },

    // Set quiz logo
    setQuizLogo: function (attachment) {
      DEBUG.log('Setting quiz logo:', attachment);

      $('#logo_attachment_id').val(attachment.id);
      $('#logo_url').val(attachment.url);

      // Update preview
      const preview = $('#logo-preview');
      if (preview.length === 0) {
        $('#logo_url').after(
          '<div id="logo-preview" class="tqc-media-preview"></div>'
        );
      }

      $('#logo-preview').html(`
        <img src="${attachment.url}" alt="Quiz Logo" style="max-width: 150px; max-height: 150px; border: 1px solid #ddd; border-radius: 4px;">
        <p style="margin: 5px 0 0 0; font-size: 12px; color: #666;">${attachment.filename}</p>
      `);

      this.showMessage('success', 'Quiz logo selected successfully!');
    },

    // Set sponsor logo
    setSponsorLogo: function (attachment, sponsorIndex) {
      DEBUG.log('Setting sponsor logo:', { attachment, sponsorIndex });

      const sponsorItem =
        sponsorIndex !== null
          ? $(`.sponsor-item[data-sponsor-index="${sponsorIndex}"]`)
          : $('.sponsor-item').last();

      if (sponsorItem.length === 0) {
        DEBUG.error('Sponsor item not found');
        return;
      }

      // Set hidden fields
      sponsorItem.find('input[name*="attachment_id"]').val(attachment.id);
      sponsorItem.find('input[name*="logo_url"]').val(attachment.url);

      // Update preview
      const preview = sponsorItem.find('.sponsor-logo-preview');
      preview
        .html(
          `
        <img src="${attachment.url}" alt="Sponsor Logo" style="max-width: 100px; max-height: 100px; border: 1px solid #ddd; border-radius: 4px;">
        <p style="margin: 5px 0 0 0; font-size: 11px; color: #666;">${attachment.filename}</p>
      `
        )
        .show();

      // Show remove button
      sponsorItem.find('.remove-sponsor-logo-btn').show();

      // Update sponsor dropdowns
      this.updateSponsorDropdowns();

      this.showMessage('success', 'Sponsor logo selected successfully!');
    },

    // Remove logo
    removeLogo: function (type, sponsorIndex = null) {
      DEBUG.log('Removing logo:', { type, sponsorIndex });

      if (type === 'quiz-logo') {
        $('#logo_attachment_id').val('');
        $('#logo_url').val('');
        $('#logo-preview').html('').hide();
        $('#remove-logo-btn').hide();
        this.showMessage('success', 'Quiz logo removed successfully!');
      } else if (type === 'sponsor-logo') {
        const sponsorItem =
          sponsorIndex !== null
            ? $(`.sponsor-item[data-sponsor-index="${sponsorIndex}"]`)
            : $('.sponsor-item').last();

        if (sponsorItem.length > 0) {
          sponsorItem.find('input[name*="attachment_id"]').val('');
          sponsorItem.find('input[name*="logo_url"]').val('');
          sponsorItem.find('.sponsor-logo-preview').html('').hide();
          sponsorItem.find('.remove-sponsor-logo-btn').hide();
          this.updateSponsorDropdowns();
          this.showMessage('success', 'Sponsor logo removed successfully!');
        }
      }
    },

    // Add new sponsor
    addSponsor: function () {
      DEBUG.log('Adding new sponsor');

      const sponsorContainer = $('#sponsors-container');
      const sponsorCount = sponsorContainer.find('.sponsor-item').length;
      const newIndex = sponsorCount;

      const sponsorHtml = `
        <div class="sponsor-item" data-sponsor-index="${newIndex}">
          <h4>Sponsor ${newIndex + 1}</h4>
          <table class="form-table">
            <tr>
              <th scope="row">Sponsor Name</th>
              <td>
                <input type="text" name="sponsors[${newIndex}][name]" class="regular-text" placeholder="Enter sponsor name">
              </td>
            </tr>
            <tr>
              <th scope="row">Sponsor Logo</th>
              <td>
                <input type="hidden" name="sponsors[${newIndex}][attachment_id]" value="">
                <input type="url" name="sponsors[${newIndex}][logo_url]" class="regular-text" placeholder="Logo URL" readonly>
                <button type="button" class="button upload-sponsor-logo-btn" data-sponsor-index="${newIndex}">Choose from Media Library</button>
                <button type="button" class="button remove-sponsor-logo-btn" data-sponsor-index="${newIndex}" style="display: none;">Remove Logo</button>
                <div class="sponsor-logo-preview" data-sponsor-index="${newIndex}" style="display: none;"></div>
              </td>
            </tr>
          </table>
          <button type="button" class="button remove-sponsor-btn" data-sponsor-index="${newIndex}">Remove Sponsor</button>
        </div>
      `;

      sponsorContainer.append(sponsorHtml);
      this.updateSponsorDropdowns();
      this.showMessage('success', 'New sponsor added successfully!');
    },

    // Remove sponsor
    removeSponsor: function (button) {
      DEBUG.log('Removing sponsor');

      const sponsorItem = button.closest('.sponsor-item');
      sponsorItem.remove();
      this.updateSponsorDropdowns();
      this.showMessage('success', 'Sponsor removed successfully!');
    },

    // Update sponsor dropdowns in prize distribution
    updateSponsorDropdowns: function () {
      DEBUG.log('Updating sponsor dropdowns');

      const sponsors = [];
      $('.sponsor-item').each(function (index) {
        const name = $(this).find('input[name*="[name]"]').val();
        if (name) {
          sponsors.push({
            index: index,
            name: name,
          });
        }
      });

      // Update all sponsor dropdowns
      $('select[name*="sponsor_id"]').each(function () {
        const currentValue = $(this).val();
        let options = '<option value="">No Sponsor</option>';

        sponsors.forEach(function (sponsor) {
          const selected = currentValue == sponsor.index ? 'selected' : '';
          options += `<option value="${sponsor.index}" ${selected}>${sponsor.name}</option>`;
        });

        $(this).html(options);
      });
    },

    // Announce winners
    announceWinners: function () {
      DEBUG.log('Announcing winners...');

      const button = $('#announce-winners');
      const originalText = button.text();
      button.prop('disabled', true).text('📢 Announcing...');

      // Get top 3 winners
      const winners = [];
      $('.tqc-winner-row').each(function (index) {
        if (index < 3) {
          const name = $(this).find('td:nth-child(2)').text().trim();
          const score = $(this).find('td:nth-child(4) strong').text().trim();
          const rank = index + 1;

          winners.push({
            rank: rank,
            name: name,
            score: score,
          });
        }
      });

      DEBUG.log('Winners to announce:', winners);

      if (winners.length > 0) {
        // Create winner announcement modal
        const announcementHtml = `
          <div class="tqc-announcement-modal" style="
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            z-index: 10000;
            display: flex;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(10px);
          ">
            <div style="
              background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
              color: white;
              padding: 40px;
              border-radius: 20px;
              text-align: center;
              max-width: 600px;
              box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
              animation: announcementSlideIn 0.5s ease-out;
            ">
              <h2 style="margin: 0 0 30px 0; font-size: 32px;">🏆 Winners Announced! 🏆</h2>
              ${winners
                .map(
                  (winner) => `
                <div style="
                  background: rgba(255, 255, 255, 0.1);
                  margin: 15px 0;
                  padding: 20px;
                  border-radius: 15px;
                  backdrop-filter: blur(10px);
                  animation: winnerReveal 0.8s ease-out ${
                    winner.rank * 0.2
                  }s both;
                ">
                  <h3 style="margin: 0 0 10px 0; font-size: 24px;">
                    ${
                      winner.rank === 1 ? '🥇' : winner.rank === 2 ? '🥈' : '🥉'
                    }
                    ${winner.rank}${
                    winner.rank === 1 ? 'st' : winner.rank === 2 ? 'nd' : 'rd'
                  } Place
                  </h3>
                  <p style="margin: 0 0 5px 0; font-size: 20px; font-weight: bold;">${
                    winner.name
                  }</p>
                  <p style="margin: 0; font-size: 16px; opacity: 0.9;">Score: ${
                    winner.score
                  }</p>
                </div>
              `
                )
                .join('')}
              <button onclick="this.parentElement.parentElement.remove()" style="
                background: rgba(255, 255, 255, 0.2);
                border: 2px solid white;
                color: white;
                padding: 15px 30px;
                border-radius: 25px;
                font-size: 16px;
                font-weight: bold;
                cursor: pointer;
                margin-top: 30px;
                transition: all 0.3s ease;
              " onmouseover="this.style.background='rgba(255,255,255,0.3)'" onmouseout="this.style.background='rgba(255,255,255,0.2)'">
                ✨ Close Announcement
              </button>
            </div>
          </div>
          <style>
            @keyframes announcementSlideIn {
              from { transform: translateY(-50px); opacity: 0; }
              to { transform: translateY(0); opacity: 1; }
            }
            @keyframes winnerReveal {
              from { transform: scale(0.8); opacity: 0; }
              to { transform: scale(1); opacity: 1; }
            }
          </style>
        `;

        $('body').append(announcementHtml);

        // Show success message
        this.showMessage('success', 'Winners announced successfully! 🎉');

        // Re-enable button after a delay
        setTimeout(() => {
          button.prop('disabled', false).text(originalText);
        }, 2000);
      } else {
        this.showMessage('error', 'No winners found to announce.');
        button.prop('disabled', false).text(originalText);
      }
    },

    // Prize image uploader functionality
    bindPrizeImageUploaderEvents: function () {
      DEBUG.log('Binding prize image uploader events...');

      // Upload prize image button
      $(document).on('click', '.upload-prize-image-btn', function (e) {
        e.preventDefault();
        const prizeCategory = $(this).data('prize-category');
        DEBUG.log('Upload prize image clicked for category:', prizeCategory);
        TQCAdmin.openPrizeImageUploader(prizeCategory);
      });

      // Remove prize image button
      $(document).on('click', '.remove-prize-image-btn', function (e) {
        e.preventDefault();
        const prizeCategory = $(this).data('prize-category');
        DEBUG.log('Remove prize image clicked for category:', prizeCategory);
        TQCAdmin.removePrizeImage(prizeCategory);
      });
    },

    openPrizeImageUploader: function (prizeCategory) {
      DEBUG.log('Opening prize image uploader for category:', prizeCategory);

      const frame = wp.media({
        title: 'Choose Prize Image',
        button: {
          text: 'Use this image'
        },
        multiple: false
      });

      frame.on('select', function () {
        const attachment = frame.state().get('selection').first().toJSON();
        DEBUG.log('Prize image selected:', attachment);
        TQCAdmin.setPrizeImage(prizeCategory, attachment);
      });

      frame.open();
    },

    setPrizeImage: function (prizeCategory, attachment) {
      DEBUG.log('Setting prize image for category:', prizeCategory, attachment);

      const prizeItem = $(`[data-prize-category="${prizeCategory}"]`).closest('tr');
      
      if (prizeItem.length > 0) {
        // Set hidden fields
        prizeItem.find(`input[name="prize_distribution[${prizeCategory}][prize_image_attachment_id]"]`).val(attachment.id);
        prizeItem.find(`input[name="prize_distribution[${prizeCategory}][prize_image_url]"]`).val(attachment.url);
        
        // Update preview
        const preview = prizeItem.find(`.prize-image-preview[data-prize-category="${prizeCategory}"]`);
        preview.html(`
          <img src="${attachment.url}" alt="Prize Image Preview" style="max-width: 150px; max-height: 100px; border: 1px solid #ddd; border-radius: 4px;">
        `).show();

        // Show remove button
        prizeItem.find(`.remove-prize-image-btn[data-prize-category="${prizeCategory}"]`).show();

        this.showMessage('success', 'Prize image set successfully!');
      }
    },

    removePrizeImage: function (prizeCategory) {
      DEBUG.log('Removing prize image for category:', prizeCategory);

      const prizeItem = $(`[data-prize-category="${prizeCategory}"]`).closest('tr');
      
      if (prizeItem.length > 0) {
        // Clear hidden fields
        prizeItem.find(`input[name="prize_distribution[${prizeCategory}][prize_image_attachment_id]"]`).val('');
        prizeItem.find(`input[name="prize_distribution[${prizeCategory}][prize_image_url]"]`).val('');
        
        // Hide preview
        prizeItem.find(`.prize-image-preview[data-prize-category="${prizeCategory}"]`).html('').hide();
        
        // Hide remove button
        prizeItem.find(`.remove-prize-image-btn[data-prize-category="${prizeCategory}"]`).hide();

        this.showMessage('success', 'Prize image removed successfully!');
      }
    },
  };

  // Initialize when document is ready
  $(document).ready(function () {
    DEBUG.log('Document ready, initializing TQC Admin...');
    TQCAdmin.init();
  });
})(jQuery);
