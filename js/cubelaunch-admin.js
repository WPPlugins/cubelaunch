// --- START OF FILE cubelaunch-admin.js ---
jQuery(document).ready(function($) {
    'use strict';
    const i18n = (typeof cubelaunchAdminData !== 'undefined' && typeof cubelaunchAdminData.i18n === 'object')
    ? cubelaunchAdminData.i18n
    : {}; // Default to an empty object if i18n is missing

// Helper function to get a translated string with a fallback
function __(key, fallbackText) {
return i18n[key] || fallbackText;
}

    //      VARIABLES SCOPED TO DOCUMENT READY
    // ========================================================
    var cropper; // Keep cropper scoped here
    var currentFace = null;
    var currentField = null;
    var showTriangleOverlay = false; // Keep triangle state scoped

    // --- WebP support probe (runs once on load) ---
    const supportsWebP = (() => {
        try {
            return document.createElement('canvas')
                .toDataURL('image/webp')
                .startsWith('data:image/webp');
        } catch { return false; }
    })();


    // ========================================================
    //      FUNCTION DEFINITIONS (Inside Document Ready)
    //      Can safely use $ alias here
    // ========================================================

function applyStriping($container) {
    var currentFaceNumber = 0; 
    var currentBlockClass = ''; 
    var isFirstSeparator = true;
    var $rows = $container.find('.form-table > tbody > tr, .cubelaunch-metabox-face-table > tbody > tr'); 
    if ($rows.length === 0) {
        return;
    }
    $rows.each(function(rowIndex) {
        var $currentRow = $(this);
        
        $currentRow.removeClass('cubelaunch-face-block-even cubelaunch-face-block-odd cubelaunch-face-separator first-separator');
        
        var isSeparator = $currentRow.hasClass('cubelaunch-face-separator') || $currentRow.find('td[colspan="2"] h3, td[colspan="2"] h4').length > 0;
        if (isSeparator) {
            
            var faceNumberForSeparator = 0;
            var $nextRow = $currentRow.next('tr');
            $nextRow.find('input[id*="_face_"], select[id*="_face_"], button[data-field*="_face_"], input[name*="_face_"], select[name*="_face_"], div[data-face]').each(function() {
                var $el = $(this);
                var sourceString = $el.attr('id') || $el.attr('name') || $el.data('field') || '';
                var faceMatch = sourceString.match(/_face_(\d+)/);
                if (faceMatch && faceMatch[1]) {
                    faceNumberForSeparator = parseInt(faceMatch[1], 10);
                    return false; 
                }
            });
           
            if (faceNumberForSeparator === 0 && currentFaceNumber > 0) {
                faceNumberForSeparator = currentFaceNumber + 1;
            } else if (faceNumberForSeparator === 0) {
                faceNumberForSeparator = 1; 
            }
            
            currentFaceNumber = faceNumberForSeparator;
            currentBlockClass = (currentFaceNumber % 2 === 0) ? 'cubelaunch-face-block-even' : 'cubelaunch-face-block-odd';
           
            $currentRow.addClass('cubelaunch-face-separator'); 
            if (isFirstSeparator) {
                $currentRow.addClass('first-separator');
                isFirstSeparator = false;
            }
           
            $currentRow.addClass(currentBlockClass);
        } else {

            var detectedFaceInRow = 0;
            var blockClassToApply = currentBlockClass; 
            
            $currentRow.find('input[id*="_face_"], select[id*="_face_"], button[data-field*="_face_"], input[name*="_face_"], select[name*="_face_"], div[data-face]').each(function() {
                var $el = $(this);
                var sourceString = $el.attr('id') || $el.attr('name') || $el.data('field') || '';
                var faceMatch = sourceString.match(/_face_(\d+)/);
                if (faceMatch && faceMatch[1]) {
                    detectedFaceInRow = parseInt(faceMatch[1], 10);
                    return false; 
                }
            });
          
            if (detectedFaceInRow > 0) {
                
                 var classBasedOnDetection = (detectedFaceInRow % 2 === 0) ? 'cubelaunch-face-block-even' : 'cubelaunch-face-block-odd';
                
                 if (classBasedOnDetection !== currentBlockClass || !currentBlockClass) {
                     blockClassToApply = classBasedOnDetection;
                     
                     if (!currentBlockClass) {
                          currentFaceNumber = detectedFaceInRow;
                          currentBlockClass = blockClassToApply;
                     }
                 }
                 
            }

            if (blockClassToApply) {
                $currentRow.addClass(blockClassToApply);
            } else {
            }
        }
    }); 
}
/**
 * Applies the correct visibility to all conditional face fields within a container.
 * CORE VERSION: Shows media row and any placeholder rows for Pro features.
 */
function applyConditionalVisibility($container) {
    if (!$container || $container.length === 0) {
        return;
    }
    
    $container.find('.cubelaunch-data-source-selector').each(function() {
        var $selector = $(this);
        var shape = $selector.data('shape');
        var face = $selector.data('face');

        // Find and show the media row.
        // The PHP field ID is '..._media' and its render function contains a select with id '..._media_type'.
        // The helper looks for an ID that STARTS with the pattern, so 'media' finds 'media_type'. This is correct.
        var $mediaRow = findFaceRow($selector, shape, face, 'media');
        if ($mediaRow.length) {
            $mediaRow.show();
        }

        // --- CORRECTED SUFFIXES TO MATCH YOUR PHP ---
        var $rotationPlaceholderRow = findFaceRow($selector, shape, face, 'rotation_placeholder_settings');
        if ($rotationPlaceholderRow.length) {
            if (shape === 'cube' || (shape === 'pyramid' && face != 1)) {
                $rotationPlaceholderRow.show();
            } else {
                $rotationPlaceholderRow.hide();
            }
        }

        var $urlPlaceholderRow = findFaceRow($selector, shape, face, 'url_placeholder_settings');
        if ($urlPlaceholderRow.length) {
            $urlPlaceholderRow.show();
        }
    }); 
}
    /**
     * Initializes base admin interactive elements (color pickers, striping, pro-gating).
     * Visibility logic is handled separately by applyConditionalVisibility.
     * Defined INSIDE document ready, but will be exposed globally later.
     */
    function initializeCubelaunchAdmin($container) {if (!$container || $container.length === 0) {return;
        }
        
        var $targetContainer = $container;
        if ($container.is('body') || $container.is('#wpbody') || $container.is('#wpbody-content') || $container.is('form[action="options.php"]')) {
            var $settingsContainer = $('#cubelaunch-face-fields');
            var $cptContainer      = $('#cubelaunch-face-fields-metabox');
            if ($settingsContainer.length)      { $targetContainer = $settingsContainer; }
            else if ($cptContainer.length)      { $targetContainer = $cptContainer; }
        } else {
            var $foundSettings = $container.find('#cubelaunch-face-fields');
            var $foundCpt      = $container.find('#cubelaunch-face-fields-metabox');
            if ($foundSettings.length) { $targetContainer = $foundSettings; }
            else if ($foundCpt.length) { $targetContainer = $foundCpt; }
        }
        if ($targetContainer.is('#cubelaunch-face-fields, #cubelaunch-face-fields-metabox')) {
            applyStriping($targetContainer);
        } else {}
       
              
              
                $targetContainer.find('.cubelaunch-media-type-selector').each(function() {
                    var $selector          = $(this);
                    var selectedMediaType  = $selector.val();
                    var face               = $selector.data('face');
                    var nameAttr           = $selector.attr('name') || '';
                    var idAttr             = $selector.attr('id')   || '';
                    var shapePrefix = 'cube'; 
                    if (nameAttr.includes('pyramid_face_') || idAttr.includes('pyramid_face_')) shapePrefix = 'pyramid';
                    var $uploadButton    = $selector.closest('tr').find('.cubelaunch_upload_media_button');
                    if ($uploadButton.length) {
                        $uploadButton.data('media-type', selectedMediaType);
                        $uploadButton.text('Upload Image');
                        var triangleOverlayNeeded = (shapePrefix === 'pyramid' && face != 1);
                        $uploadButton.data('triangle-overlay', triangleOverlayNeeded);
                         
                    }
                });
        
        $container.find('.cubelaunch-color-field').each(function() {
            var $el = $(this);
            if (typeof $.fn.wpColorPicker === 'function') {
                
                if ($el.closest('.wp-picker-container').length > 0 || $el.data('wpWpColorPickerInstance')) {return; // Skip if it looks like it's already initialized
                }
                try {
                    $el.wpColorPicker(); 
                } catch (e) {
                }
            } else {
                
                if (!window.wpColorPickerWarned) {window.wpColorPickerWarned = true;
                }
            }
        });
        
        
        attachEventHandlers(); 
    } 
   
    function findFaceRow($selector, shape, face, field) {
        
        var nameAttr = $selector.attr('name') || '';
        var idAttr = $selector.attr('id') || ''; 
        var idPrefix = '';
        
        if (nameAttr.indexOf('_cubelaunch_') === 0) {
            
            idPrefix = '_cubelaunch_' + shape + '_face_' + face + '_';
        } else if (nameAttr.indexOf('cubelaunch_settings[') === 0) {
            
            idPrefix = shape + '_face_' + face + '_'; 
        } else if (idAttr.indexOf('cubelaunch_settings_') === 0) {
            
            idPrefix = 'cubelaunch_settings_' + shape + '_face_' + face + '_'; 
        }
        
        
        var $container = $selector.closest('#cubelaunch-face-fields, #cubelaunch-face-fields-metabox');
        if ($container.length === 0) {
            
            $container = $selector.closest('tbody'); 
            if ($container.length === 0) {
                 $container = $('body'); 
            }
        }
        
         var targetIdSelector = '[id^="' + CSS.escape(idPrefix + field) + '"]';
         
         var $foundElement = $container.find(targetIdSelector);
        
        return $foundElement.closest('tr');
    }
/**
     * Updates the position and size of the triangle overlay to match the Cropper.js crop box.
     * Defined INSIDE document ready. Uses scoped 'cropper' and 'showTriangleOverlay' vars.
     */
function updateTriangleOverlay() {
    if (!cropper || !showTriangleOverlay) {
        return;
    }
    try {
         var cropBoxData = cropper.getCropBoxData();
         var $overlay = $('#cubelaunch-triangle-overlay');
        if ($overlay.length && cropBoxData && cropBoxData.width > 0 && cropBoxData.height > 0) {
            
             var relativeLeft = cropBoxData.left;
             var relativeTop = cropBoxData.top;
             
             var cssToApply = {
                 position: 'absolute',
                  width: cropBoxData.width + 'px',
                  height: cropBoxData.height + 'px',
                  left: relativeLeft + 'px',
                  top: relativeTop + 'px',
                 display: 'block', 
                 'pointer-events': 'none'
             };
             $overlay.css(cssToApply); 
        } else if ($overlay.length) {
             $overlay.css('display', 'none'); 
        }
    } catch (error) {$('#cubelaunch-triangle-overlay').css('display', 'none');
    }
}
    
    function esc_html(string) {
        if (string === null || string === undefined) return '';
        var map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return String(string).replace(/[&<>"']/g, function(m) { return map[m]; });
    }
    function esc_url(url) {
         if (url === null || url === undefined) return '';
         
         return String(url).replace(/"/g, '%22').replace(/'/g, '%27'); 
    }
   // --- Attach Event Handlers (Called from initializeCubelaunchAdmin) ---
var handlersAttached = false;

function attachEventHandlers() {
    // For development: console.assert(handlersAttached === false, "attachEventHandlers called but handlersAttached is already true!");
    if (handlersAttached) return;

    // --- Data Source Change Handler ---
    $('body').off('.cubelaunchDataSource').on('change.cubelaunchDataSource', '.cubelaunch-data-source-selector', function() {
        var $currentContainer = $(this).closest('#cubelaunch-face-fields, #cubelaunch-face-fields-metabox');
        if (!$currentContainer.length) $currentContainer = $('body');
        applyConditionalVisibility($currentContainer);
    });

    // --- Media Type Change Handler ---
    $('body').off('.cubelaunchMediaType').on('change.cubelaunchMediaType', '.cubelaunch-media-type-selector', function() {
        var $selector = $(this);
        var selectedMediaType = $selector.val(); // In Core, this will always be 'image' due to disabled 'video' option
        var face = $selector.data('face');
        var nameAttr = $selector.attr('name') || '';
        var idAttr = $selector.attr('id') || '';
        var shapePrefix = 'cube';

        // Determine shapePrefix
        var $dataSourceSelector = findFaceRow($selector, 'cube', face, 'data_source').find('.cubelaunch-data-source-selector');
        if (!$dataSourceSelector.length) {
            $dataSourceSelector = findFaceRow($selector, 'pyramid', face, 'data_source').find('.cubelaunch-data-source-selector');
        }
        if ($dataSourceSelector.length && $dataSourceSelector.data('shape')) { // Check if data-shape exists
            shapePrefix = $dataSourceSelector.data('shape');
        } else { // Fallback if data-shape is not on the data source selector
            if (nameAttr.includes('pyramid_face_') || idAttr.includes('pyramid_face_')) { shapePrefix = 'pyramid'; }
            else if (nameAttr.startsWith('_cubelaunch_pyramid_') || idAttr.startsWith('_cubelaunch_pyramid_')) { shapePrefix = 'pyramid'; }
            else if (nameAttr.startsWith('cubelaunch_settings[pyramid_')) { shapePrefix = 'pyramid'; }
        }

        var $currentRow = $selector.closest('tr');
        var $uploadButton = $currentRow.find('.cubelaunch_upload_media_button');
        // $mediaUrlInputRow and $mediaUrlInput are not strictly used by Core's logic in this handler,
        // but Pro might extend this, so keeping their declaration is fine.
        var $mediaUrlInputRow = findFaceRow($selector, shapePrefix, face, 'media');
        var $mediaUrlInput = $mediaUrlInputRow.find('input[id*="_media"], input[name*="_media"]');

        if ($uploadButton.length) {
            $uploadButton
                .data('media-type', 'image') // Core only supports image upload
                .text(__( 'uploadImageButtonText', 'Upload Image' )) // Use i18n helper
                .data('triangle-overlay', (shapePrefix === 'pyramid' && face !== 1));
        }

        // Call visibility logic - this should run regardless of whether the button was found or not,
        // as other fields might need to be shown/hidden based on media type.
        var $currentContainer = $selector.closest('#cubelaunch-face-fields, #cubelaunch-face-fields-metabox');
        if (!$currentContainer.length) $currentContainer = $('body');
        applyConditionalVisibility($currentContainer);
    });

    // **Upload Media Button Click**
    $('body').off('click.cubelaunchUpload').on('click.cubelaunchUpload', '.cubelaunch_upload_media_button', function(e) {
        e.preventDefault();
        var $button = $(this);
        currentField = $button.data('field');
        var uploadMediaType = $button.data('media-type') || 'image'; // Core will effectively always use 'image'
        showTriangleOverlay = $button.data('triangle-overlay') === true || $button.data('triangle-overlay') === 'true';

        if (!currentField) {
            alert(__( 'errorNoFieldToUpdate', "Error: Could not determine which field to update." ));
            return;
        }
        if (typeof wp === 'undefined' || typeof wp.media === 'undefined') {
            alert(__( 'errorWpMediaMissing', "WordPress media library script not loaded correctly." ));
            return;
        }

        var escapedFieldId = CSS.escape(currentField);
        var $fieldInput = $('#' + escapedFieldId);
        var $previewContainer = $('#' + escapedFieldId + '_preview');

        if ($fieldInput.length === 0) {
            // Silently return if field not found, error should ideally be caught earlier or logged server-side if field is missing
            return;
        }

        // Frame options for Core (effectively always image)
        var frameTitle = (uploadMediaType === 'video') ? __( 'titleSelectVideo', 'Select or Upload Video') : __( 'titleSelectImage', 'Select or Upload Image');
        var buttonText = (uploadMediaType === 'video') ? __( 'btnUseVideo', 'Use this video') : __( 'btnUseImage', 'Use this image');

        var frameOptions = {
            title: frameTitle,
            button: { text: buttonText },
            multiple: false,
            library: { type: uploadMediaType } // Core JS gets 'image' from button data-media-type
        };
        var frame = wp.media(frameOptions);

        frame.on('select', function() {
            var attachment = frame.state().get('selection').first().toJSON();

            if ($fieldInput.length) {
                $fieldInput.prop('disabled', false).removeAttr('disabled');
            }
            $fieldInput.val(attachment.url);
            $fieldInput.trigger('change').trigger('cubelaunchMediaUrl:updated');

            // For Core, uploadMediaType will be 'image'
            if (uploadMediaType === 'image') {
                if($previewContainer.length) $previewContainer.html('');
                var $cropperImage = $('#cubelaunch-cropper-image');
                var $cropperModal = $('#cubelaunch-cropper-modal');
                var $triangleOverlay = $('#cubelaunch-triangle-overlay');

                if ($cropperImage.length === 0 || $cropperModal.length === 0 || $triangleOverlay.length === 0) {
                    alert(__( 'errorCropperUIMissing', "Error: Cropper UI is missing." ));
                    if($previewContainer.length) $previewContainer.html('<img src="' + esc_url(attachment.url) + '" style="max-width:200px;height:auto;" alt="' + __( 'altPreview', 'Preview' ) + '">');
                    return;
                }
                $cropperImage.attr('src', attachment.url);

                if (showTriangleOverlay) {
                    $triangleOverlay.addClass('show').css({ display: 'block', visibility: 'hidden', opacity: 0 });
                } else {
                    $triangleOverlay.removeClass('show').css('display', 'none');
                }
                $cropperModal.addClass('show');

                if (cropper) { cropper.destroy(); cropper = null; }
                var imageElement = document.getElementById('cubelaunch-cropper-image');

                if (typeof Cropper === 'undefined') {
                    alert(__( 'errorCropperLibMissing', "Error: Image cropping library not found." ));
                    $cropperModal.removeClass('show');
                    if($previewContainer.length) $previewContainer.html('<img src="' + esc_url(attachment.url) + '" style="max-width:200px;height:auto;" alt="' + __( 'altPreview', 'Preview' ) + '">');
                    return;
                }

                if (imageElement) {
                    cropper = new Cropper(imageElement, {
                        aspectRatio: 1,
                        viewMode: 1,
                        responsive: true,
                        modal: true,
                        guides: true,
                        center: true,
                        highlight: true,
                        background: false,
                        autoCropArea: 0.9,
                        dragMode: 'move',
                        cropBoxMovable: true,
                        cropBoxResizable: true,
                        crop: function(event) {
                            if (showTriangleOverlay) { updateTriangleOverlay(); }
                        },
                        ready: function() {
                            setTimeout(function() {
                                 if (showTriangleOverlay) {
                                     updateTriangleOverlay();
                                     $('#cubelaunch-triangle-overlay').css({ visibility: 'visible', opacity: 1 });
                                 }
                             }, 200);
                        }
                    });
                } else {
                     if($previewContainer.length) $previewContainer.html('<img src="' + esc_url(attachment.url) + '" style="max-width:200px;height:auto;" alt="' + __( 'altPreview', 'Preview' ) + '">');
                     $cropperModal.removeClass('show');
                 }
            } else { // uploadMediaType === 'video' - This branch won't be hit often by Core's UI but good to keep robust
                if ($previewContainer.length) {
                    var videoPreviewHTML = '<video src="' + esc_url(attachment.url) + '" style="max-width:200px; height:auto;" controls></video>';
                    $previewContainer.html(videoPreviewHTML);
                }
                $('#cubelaunch-cropper-modal').removeClass('show');
                if (cropper) { cropper.destroy(); cropper = null; }
            }
        });
        frame.open();
    });

    // **Remove Media Button**
    $('body').off('click.cubelaunchRemove').on('click.cubelaunchRemove', '.cubelaunch_remove_media_button', function(e) {
        e.preventDefault();
        var field = $(this).data('field');
        if (field) {
             var escapedFieldId = CSS.escape(field);
             $('#' + escapedFieldId).val('').trigger('change');
             $('#' + escapedFieldId + '_preview').empty();
        }
    });

    // **Cropper Save Button Handler**
    $('body').off('click.cubelaunchCropSave').on('click.cubelaunchCropSave', '#cubelaunch-cropper-save', function() {
         if (!cropper) {
             alert(__( 'errorCropperNotInit', "Cropper not initialized." ));
             return;
         }
         if (!currentField) {
             alert(__( 'errorTargetFieldNotSet', "Error: Target field not set." ));
             return;
         }
         var $saveButton = $(this);
         var $cancelButton = $('#cubelaunch-cropper-cancel');
         var $spinner = $('#cubelaunch-cropper-spinner').addClass('is-active');
         $saveButton.prop('disabled', true);
         $cancelButton.prop('disabled', true);
         var useTriangle = showTriangleOverlay;

         var processBlob = function(blob, filename) {
             var formData = new FormData();
             formData.append('file', blob, filename);
             formData.append('action', 'cubelaunch_upload_cropped_image');

             if (typeof cubelaunchAdminData === 'undefined' || !cubelaunchAdminData.nonce) {
                 alert(__( 'errorSecurityTokenMissing', "Error: Security token missing. Cannot upload image." ));
                 $spinner.removeClass('is-active');
                 $saveButton.prop('disabled', false);
                 $cancelButton.prop('disabled', false);
                 return;
             }
             formData.append('security', cubelaunchAdminData.nonce);

             $.ajax({
                 url: (typeof cubelaunchAdminData !== 'undefined' && cubelaunchAdminData.ajaxUrl) ? cubelaunchAdminData.ajaxUrl : ajaxurl,
                 type: 'POST',
                 data: formData,
                 contentType: false,
                 processData: false,
                 success: function(response) {
                     if (response.success && currentField && response.data.url) {
                         var escapedFieldId = CSS.escape(currentField);
                         var $fieldInput = $('#' + escapedFieldId);
                         var $previewContainer = $('#' + escapedFieldId + '_preview');
                         if ($fieldInput.length) {
                              $fieldInput.val(response.data.url).trigger('change');
                         }
                         if ($previewContainer.length) {
                             $previewContainer.html('<img src="' + esc_url(response.data.url) + '" style="max-width:200px;height:auto;" alt="' + __( 'altCroppedPreview', 'Cropped Preview' ) + '">');
                         }
                     } else {
                         var errorMsgFromServer = (response.data && response.data.message) ? response.data.message : __( 'errorUnknownUpload', 'Unknown upload error' );
                         alert(__( 'errorUploadPrefix', 'Upload Error:' ) + ' ' + errorMsgFromServer); // Ensure errorMsgFromServer is safe if displayed raw
                     }
                 },
                 error: function(jqXHR, textStatus, errorThrown) {
                     alert(__( 'errorAjaxUpload', "AJAX error during image upload. Check the developer console for details." ));
                 },
                 complete: function() {
                     $('#cubelaunch-triangle-overlay').removeClass('show').hide();
                     $('#cubelaunch-cropper-modal').removeClass('show');
                     if (cropper) { cropper.destroy(); cropper = null; }
                     $saveButton.prop('disabled', false);
                     $cancelButton.prop('disabled', false);
                     $spinner.removeClass('is-active');
                 }
            });
         };

        try {
             var canvasOptions = {
                 fillColor: 'transparent',
                 imageSmoothingEnabled: true,
                 imageSmoothingQuality: 'high'
             };
             var targetCanvas = cropper.getCroppedCanvas(canvasOptions);
             if (!targetCanvas) {
                 // This error is more for developers.
                 throw new Error(__( 'errorGetCroppedCanvas', "Failed to get cropped canvas from Cropper." ));
             }

             if (useTriangle) {
                 var triangleCanvas = document.createElement('canvas');
                 triangleCanvas.width = targetCanvas.width;
                 triangleCanvas.height = targetCanvas.height;
                 var ctx = triangleCanvas.getContext('2d');
                 ctx.beginPath();
                 ctx.moveTo(triangleCanvas.width / 2, 0);
                 ctx.lineTo(0, triangleCanvas.height);
                 ctx.lineTo(triangleCanvas.width, triangleCanvas.height);
                 ctx.closePath();
                 ctx.clip();
                 ctx.drawImage(targetCanvas, 0, 0, triangleCanvas.width, triangleCanvas.height);
                 targetCanvas = triangleCanvas;
             }

             const wantsTransparency = useTriangle;
            let mimeType; // Prefer WebP for size, fallback to PNG for transparency, JPEG for opaque if no WebP

            if (wantsTransparency) {
                mimeType = supportsWebP ? 'image/webp' : 'image/png';
            } else {
                mimeType = supportsWebP ? 'image/webp' : 'image/jpeg';
            }

            const quality = 0.85;   // Only used for WebP/JPEG

            targetCanvas.toBlob(
                function(blob) {
                    if (!blob) {
                        alert(__( 'errorCreatingBlob', "Error creating image blob from canvas." ));
                        throw new Error(__( 'errorBlobCreationFailed', "Blob creation failed after cropping/masking." ));
                    }
                    const ext = mimeType.split('/')[1];
                    const filename = useTriangle
                        ? `cubelaunch_triangular_cropped.${ext}`
                        : `cubelaunch_cropped.${ext}`;
                    processBlob(blob, filename);
                },
                mimeType,
                /^(image\/png)$/i.test(mimeType) ? undefined : quality
            );

        } catch (error) {
             alert(__( 'errorPreparingCroppedImage', 'Error preparing cropped image:' ) + ' ' + error.message);
             $saveButton.prop('disabled', false); $cancelButton.prop('disabled', false); $spinner.removeClass('is-active');
             $('#cubelaunch-triangle-overlay').removeClass('show').hide();
             $('#cubelaunch-cropper-modal').removeClass('show');
             if (cropper) { cropper.destroy(); cropper = null; }
             currentField = null; showTriangleOverlay = false;
         }
    });

    // **Cropper Cancel Button Handler**
    $('body').off('click.cubelaunchCropCancel').on('click.cubelaunchCropCancel', '#cubelaunch-cropper-cancel', function() {
        $('#cubelaunch-triangle-overlay').removeClass('show').hide();
        $('#cubelaunch-cropper-modal').removeClass('show');
        if (cropper) { cropper.destroy(); cropper = null; }
        currentField = null;
        currentFace = null;
        showTriangleOverlay = false;
    });

    // **Shape Selector Change (AJAX on Settings Page)**
    $('body').off('change.cubelaunchShape').on('change.cubelaunchShape', 'select[name="cubelaunch_settings[selected_shape]"]', function() {
        var selectedShape = $(this).val();
        var $faceFieldsContainer = $('#cubelaunch-face-fields');
        if ($faceFieldsContainer.length === 0) { return; }

        $faceFieldsContainer.css('opacity', 0.5).html('<p style="text-align:center; padding: 20px;"><span class="spinner is-active" style="float:none; visibility: visible;"></span> ' + __( 'loadingText', 'Loading face settings...' ) + '</p>');

         if (typeof cubelaunchAdminData === 'undefined' || !cubelaunchAdminData.nonce || !cubelaunchAdminData.ajaxUrl) {
              $faceFieldsContainer.css('opacity', 1).html('<p style="color: red;">' + __( 'errorCannotLoadSettings', 'Error: Cannot load settings (missing security token or URL).' ) + '</p>');
              return;
         }

         $.ajax({
            url: (typeof cubelaunchAdminData !== 'undefined' && cubelaunchAdminData.ajaxUrl) ? cubelaunchAdminData.ajaxUrl : ajaxurl,
            type: 'POST',
            data: { action: 'cubelaunch_get_face_fields', shape: selectedShape, security: cubelaunchAdminData.nonce },
            success: function(response) {
                $faceFieldsContainer.css('opacity', 1);
                if (response.success && response.data.fields && Array.isArray(response.data.fields)) {
                    var $table = $faceFieldsContainer.find('table.form-table');
                    if (!$table.length) {
                        $faceFieldsContainer.html('<table class="form-table"><tbody></tbody></table>');
                        $table = $faceFieldsContainer.find('table.form-table');
                    }
                    var $tableBody = $table.find('tbody');
                    if (!$tableBody.length) {
                        $table.append('<tbody></tbody>');
                        $tableBody = $table.find('tbody');
                    }
                    $tableBody.empty();
                    var fieldsData = response.data.fields;
                    var currentFaceNum = 0; // Renamed from currentFace to avoid conflict with scoped var
                    var faceLabel = '';
                    fieldsData.forEach(function(fieldInfo, index) {
                        var faceMatch = fieldInfo.field_id.match(/_(?:cube|pyramid)_face_(\d+)_/);
                        var faceNumber = faceMatch ? parseInt(faceMatch[1], 10) : 0;
                        if (faceNumber > 0 && faceNumber !== currentFaceNum) {
                            currentFaceNum = faceNumber;
                            faceLabel = fieldInfo.label_text
                                ? fieldInfo.label_text.replace(/\s+(?:Data Source|CoinGecko Coin ID|Stock Symbol \(IEX\)|Media \(Image\/Video\)|Fallback Image \(for Video\)|Clickable URL \(Optional\)|Texture Rotation|Quote Currency|Chart History \/ Detail)$/i, '').trim()
                                : '';
                            if (!faceLabel) {
                                faceLabel = (selectedShape === 'pyramid')
                                          ? (faceNumber === 1 ? __( 'labelBase', 'Base' ) : __( 'labelSide', 'Side ') + (faceNumber - 1))
                                          : __( 'labelFace', 'Face ') + faceNumber;
                            }
                            $('<tr>').addClass('cubelaunch-face-separator')
                                     .append($('<td colspan="2" style="padding-top: 20px; padding-bottom: 0; border-top: 1px solid #ddd;">').html('<h3>' + esc_html(faceLabel) + ' ' + __( 'labelSettingsSuffix', 'Settings') + '</h3>'))
                                     .appendTo($tableBody);
                        }
                        $('<tr>').attr('id', 'row-' + fieldInfo.field_id.replace(/[\[\]]/g, '_'))
                                 .append($('<th>').attr('scope', 'row').html(esc_html(fieldInfo.label_text || '')))
                                 .append($('<td>').html(fieldInfo.content_html || ''))
                                 .appendTo($tableBody);
                    });

                    initializeCubelaunchAdmin($faceFieldsContainer);
                    applyConditionalVisibility($faceFieldsContainer);
                } else {
                    var errorMsgFromServer = (response.data && response.data.message) ? response.data.message : __( 'errorInvalidDataReceived', 'Invalid data received');
                    $faceFieldsContainer.html(
                        '<p style="color: red;">' + __( 'errorUpdatingFaceFields', 'Error updating face fields:' ) + ' ' + esc_html(errorMsgFromServer) + '</p>'
                    );
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                var $faceFieldsContainer = $('#cubelaunch-face-fields'); // Re-select in error scope
                $faceFieldsContainer.css('opacity', 1);
                $faceFieldsContainer.html(
                    '<p style="color: red;">' + __( 'ajaxRequestFailed', 'AJAX request failed. Could not load face settings. Check browser console.' ) + '</p>'
                );
            }
        });
    });

    // Add resize listener for cropper overlay
    $(window).on('resize.cubelaunchCropper', function() {
        if (cropper && $('#cubelaunch-cropper-modal').hasClass('show')) {
            updateTriangleOverlay();
        }
    });

    handlersAttached = true;
}

// **Modal Setup** (Runs once on document ready)
    
    if ($('#cubelaunch-cropper-modal').length === 0) {
        var modalTitle = __( 'modalTitleCropImage', 'Crop Image' ); 
        var modalBtnSave = __( 'modalBtnCropSave', 'Crop & Save' ); 
        var modalBtnCancel = __( 'modalBtnCancel', 'Cancel' );
        var modalTemplate = `
            <div id="cubelaunch-cropper-modal" class="cubelaunch-cropper-modal">
                <div class="cubelaunch-cropper-content">
                     <h2 id="cubelaunch-cropper-title" style="text-align: center; margin-bottom: 15px;">${modalTitle}</h2>
                     <div class="cubelaunch-cropper-image-wrapper">
                        <img id="cubelaunch-cropper-image" src="" alt="${__( 'altImageCropper', 'Image Cropper' )}" style="max-width: 100%;">
                        <div id="cubelaunch-triangle-overlay" style="position: absolute; top: 0; left: 0; display: none; pointer-events: none;">
                             <svg width="100%" height="100%" viewBox="0 0 100 100" preserveAspectRatio="none">
                                <defs><mask id="triangle-mask"><rect width="100" height="100" fill="white"/><polygon points="50,0 0,100 100,100" fill="black"/></mask></defs>
                                <rect width="100" height="100" fill="rgba(0,0,0,0.5)" mask="url(#triangle-mask)"/>
                                <polygon points="50,0 0,100 100,100" fill="none" stroke="#fff" stroke-width="1" vector-effect="non-scaling-stroke"/>
                            </svg>
                        </div>
                    </div>
                    <div class="cubelaunch-cropper-buttons">
                        <button id="cubelaunch-cropper-save" class="button button-primary">${modalBtnSave}</button>
                        <button id="cubelaunch-cropper-cancel" class="button">${modalBtnCancel}</button>
                        <span id="cubelaunch-cropper-spinner" class="spinner"></span>
                    </div>
                </div>
            </div>`;
        $('body').append(modalTemplate);
    } else {}
        // --- Initial Page Load Logic ---
        if (typeof cubelaunchAdminData !== 'undefined') {
            var initialContext = cubelaunchAdminData.context || 'unknown';
            
            // Always run the base initializer (color pickers, etc.)
            initializeCubelaunchAdmin($('body')); 
            
            // Only run Core's visibility logic if Pro is NOT active
            if (!cubelaunchAdminData.isPro) {
                applyConditionalVisibility($('body'));
            }
            
            if (initialContext === 'settings_page') {
                var $shapeSelectorSettings = $('select[name="cubelaunch_settings[selected_shape]"]');
                var $faceFieldsContainerSettings = $('#cubelaunch-face-fields');
                if ($shapeSelectorSettings.length && $faceFieldsContainerSettings.length) {
                    if ($.trim($faceFieldsContainerSettings.find('tbody').html() || $faceFieldsContainerSettings.html()) === '' || $faceFieldsContainerSettings.find('.spinner').length > 0) {
                        $shapeSelectorSettings.trigger('change.cubelaunchShape');
                    }
                }
            }
        } else {
            // Fallback for cases where cubelaunchAdminData might be missing
            initializeCubelaunchAdmin($('body'));
            applyConditionalVisibility($('body'));
        }
        
        // Restore only a submitted Coming Soon form, after initial layout work.
        function initializeComingSoonScroll() {
            const pageUrl = new URL(window.location.href);
            if (pageUrl.searchParams.get('page') !== 'cubelaunch-coming-soon') return;
            const optionPage = document.querySelector('form[action="options.php"] input[name="option_page"][value="cubelaunchSettings"]');
            if (!optionPage) return;
            const key = 'cubelaunch:coming-soon:scroll:' + window.location.pathname;
            optionPage.form.addEventListener('submit', function() {
                try { window.sessionStorage.setItem(key, String(window.scrollY)); } catch {}
            });
            let saved;
            try {
                saved = window.sessionStorage.getItem(key);
            } catch { return; }
            function clearSaved() {
                try { window.sessionStorage.removeItem(key); } catch {}
            }
            if (saved === null) return;
            if (pageUrl.searchParams.get('settings-updated') !== 'true') {
                clearSaved();
                return;
            }
            const position = Number(saved);
            if (!Number.isFinite(position) || position < 0) {
                clearSaved();
                return;
            }
            function restore() {
                window.requestAnimationFrame(function() {
                    window.requestAnimationFrame(function() {
                        window.scrollTo({ top: position, left: 0, behavior: 'instant' });
                        clearSaved();
                    });
                });
            }
            function afterLoad() {
                if ($.active) $(document).one('ajaxStop.cubelaunchScroll', restore);
                else restore();
            }
            if (document.readyState === 'complete') afterLoad();
            else window.addEventListener('load', afterLoad, { once: true });
        }
        initializeComingSoonScroll();

        window.CubeLaunchAdmin = {
            initialize: initializeCubelaunchAdmin,
            applyVisibility: applyConditionalVisibility
        };
    }); // --- End of jQuery(document).ready ---
