/**
 * Kwezi Proctored Quiz - Client-side Proctoring
 * 
 * @package    mod_kwezi_proctorquiz
 * @copyright  2026 Kwezi Learn Platform
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define(['jquery', 'core/ajax', 'core/notification'], function($, Ajax, Notification) {
    
    var ProctorMonitor = {
        proctorattemptid: null,
        videoElement: null,
        stream: null,
        faceDetectionInterval: null,
        snapshotInterval: null,
        violationCount: 0,
        
        /**
         * Initialize proctoring
         */
        init: function(proctorattemptid) {
            this.proctorattemptid = proctorattemptid;
            this.setupWebcam();
            this.setupEventListeners();
            this.startMonitoring();
        },
        
        /**
         * Setup webcam access
         */
        setupWebcam: function() {
            var self = this;
            
            navigator.mediaDevices.getUserMedia({ video: true, audio: true })
                .then(function(stream) {
                    self.stream = stream;
                    self.videoElement = document.getElementById('proctor-video');
                    if (self.videoElement) {
                        self.videoElement.srcObject = stream;
                    }
                })
                .catch(function(error) {
                    Notification.alert('Error', 'Webcam access is required for this quiz.', 'OK');
                    self.logViolation('webcam_denied', 'high', 'User denied webcam access');
                });
        },
        
        /**
         * Setup event listeners for violations
         */
        setupEventListeners: function() {
            var self = this;
            
            // Detect tab switching
            document.addEventListener('visibilitychange', function() {
                if (document.hidden) {
                    self.logViolation('tab_switch', 'high', 'User switched tabs');
                }
            });
            
            // Detect window blur
            window.addEventListener('blur', function() {
                self.logViolation('window_blur', 'medium', 'Quiz window lost focus');
            });
            
            // Prevent right click
            document.addEventListener('contextmenu', function(e) {
                e.preventDefault();
                self.logViolation('right_click', 'low', 'Right click attempted');
            });
            
            // Prevent copy
            document.addEventListener('copy', function(e) {
                e.preventDefault();
                self.logViolation('copy_paste', 'medium', 'Copy attempted');
            });
            
            // Prevent paste
            document.addEventListener('paste', function(e) {
                e.preventDefault();
                self.logViolation('copy_paste', 'medium', 'Paste attempted');
            });
            
            // Detect fullscreen exit
            document.addEventListener('fullscreenchange', function() {
                if (!document.fullscreenElement) {
                    self.logViolation('fullscreen_exit', 'medium', 'Exited fullscreen mode');
                }
            });
            
            // Keyboard shortcuts
            document.addEventListener('keydown', function(e) {
                // Prevent common cheating shortcuts
                if ((e.ctrlKey || e.metaKey) && (e.key === 'c' || e.key === 'v' || e.key === 'x')) {
                    e.preventDefault();
                    self.logViolation('keyboard_shortcut', 'low', 'Attempted keyboard shortcut: ' + e.key);
                }
                
                // Prevent Alt+Tab, Cmd+Tab
                if (e.altKey && e.key === 'Tab') {
                    e.preventDefault();
                    self.logViolation('alt_tab', 'high', 'Alt+Tab attempted');
                }
            });
        },
        
        /**
         * Start monitoring processes
         */
        startMonitoring: function() {
            var self = this;
            
            // Face detection every 3 seconds
            this.faceDetectionInterval = setInterval(function() {
                self.detectFace();
            }, 3000);
            
            // Take snapshot every 30 seconds
            this.snapshotInterval = setInterval(function() {
                self.takeSnapshot();
            }, 30000);
            
            // Request fullscreen
            this.requestFullscreen();
        },
        
        /**
         * Detect face using simple method (in production, use TensorFlow.js or similar)
         */
        detectFace: function() {
            var self = this;
            
            // In production, this would use actual face detection
            // For now, we'll assume basic video stream check
            if (!this.videoElement || this.videoElement.paused) {
                this.logViolation('face_not_detected', 'high', 'No face detected in frame');
            }
            
            // TODO: Implement actual face detection with TensorFlow.js
            // - Load face detection model
            // - Analyze video frame
            // - Count faces (should be exactly 1)
            // - Verify it's the same face (face recognition)
        },
        
        /**
         * Take snapshot from webcam
         */
        takeSnapshot: function() {
            var self = this;
            
            if (!this.videoElement) {
                return;
            }
            
            var canvas = document.createElement('canvas');
            canvas.width = this.videoElement.videoWidth;
            canvas.height = this.videoElement.videoHeight;
            
            var context = canvas.getContext('2d');
            context.drawImage(this.videoElement, 0, 0, canvas.width, canvas.height);
            
            var imageData = canvas.toDataURL('image/png');
            
            // Send snapshot to server
            Ajax.call([{
                methodname: 'mod_kwezi_proctorquiz_save_snapshot',
                args: {
                    proctorattemptid: this.proctorattemptid,
                    imagedata: imageData
                }
            }]);
        },
        
        /**
         * Log a violation
         */
        logViolation: function(type, severity, description) {
            var self = this;
            
            this.violationCount++;
            
            // Take snapshot on violation
            var snapshot = null;
            if (this.videoElement) {
                var canvas = document.createElement('canvas');
                canvas.width = this.videoElement.videoWidth;
                canvas.height = this.videoElement.videoHeight;
                var context = canvas.getContext('2d');
                context.drawImage(this.videoElement, 0, 0, canvas.width, canvas.height);
                snapshot = canvas.toDataURL('image/png');
            }
            
            // Send to server
            Ajax.call([{
                methodname: 'mod_kwezi_proctorquiz_log_violation',
                args: {
                    proctorattemptid: this.proctorattemptid,
                    violationtype: type,
                    severity: severity,
                    description: description,
                    snapshot: snapshot
                },
                done: function() {
                    // Show warning to user
                    self.showViolationWarning();
                },
                fail: Notification.exception
            }]);
        },
        
        /**
         * Show violation warning to user
         */
        showViolationWarning: function() {
            var warningDiv = $('#proctor-warning');
            if (warningDiv.length === 0) {
                $('body').append('<div id="proctor-warning" style="position:fixed;top:0;left:0;right:0;background:red;color:white;padding:10px;text-align:center;z-index:9999;">Warning: Suspicious behavior detected! Your actions are being monitored.</div>');
                
                setTimeout(function() {
                    $('#proctor-warning').fadeOut();
                }, 5000);
            } else {
                warningDiv.fadeIn();
                setTimeout(function() {
                    warningDiv.fadeOut();
                }, 5000);
            }
        },
        
        /**
         * Request fullscreen mode
         */
        requestFullscreen: function() {
            var elem = document.documentElement;
            
            if (elem.requestFullscreen) {
                elem.requestFullscreen();
            } else if (elem.webkitRequestFullscreen) {
                elem.webkitRequestFullscreen();
            } else if (elem.msRequestFullscreen) {
                elem.msRequestFullscreen();
            }
        },
        
        /**
         * Stop monitoring
         */
        stopMonitoring: function() {
            if (this.faceDetectionInterval) {
                clearInterval(this.faceDetectionInterval);
            }
            if (this.snapshotInterval) {
                clearInterval(this.snapshotInterval);
            }
            if (this.stream) {
                this.stream.getTracks().forEach(track => track.stop());
            }
        }
    };
    
    return ProctorMonitor;
});
