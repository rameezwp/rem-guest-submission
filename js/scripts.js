jQuery(document).ready(function($) {
// Creating Property
    
    $('.imageupload').on('change', function() {
        var customeclass = readImageFile(this);
        $(this).addClass(customeclass);
        $(this).closest('label').hide();
    });
    /*
     **============= Create Uploaded Image HTML  ================ 
     */
    function uploadedImageHTML(customeclass, image_url) {
        let html = '';
        html += '<div class="rem-img-box" style="height: auto;">';
        html += '<img src="' + image_url + '">';
        html += '<span class="dashicons dashicons-dismiss rem-media-delete" data-fileinput="'+customeclass+'">';
        html += '</div>';

        return html;
    }
    function readImageFile(input){
        var resp = '';
        for (let i = 0; i < input.files.length; i++) {
            if (input.files && input.files[i]) {
                var reader = new FileReader();
                var extension = input.files[i].name.split('.').pop().toLowerCase();
                var customeclass = '';
                rendom_number = Math.floor((Math.random() * 100) + 1);
                customeclass = extension+rendom_number;
                reader.fileName = input.files[i].name;
                reader.onload = function(e) {
                    
                    var filename = e.target.fileName;
                    var image_url = e.target.result;
                    // Get Uploaded Image HTML BOX
                    var extension = filename.split('.').pop().toLowerCase();
                    const imageHTML = uploadedImageHTML(customeclass, image_url);
                   
                    $('.thumbs-prev').prepend(imageHTML);
                }

                reader.readAsDataURL(input.files[0]);
                resp = customeclass;
            } else {
                alert("Sorry - you're browser doesn't support the FileReader API");
            }
        }
        return resp;
    }

    $('.attachmentsupload').on('change', function() {
        var customeclass = readAttachmentFile(this);
        $(this).addClass(customeclass);
        $(this).closest('label').hide();
    });

    function readAttachmentFile(input){
        
        var resp = '';
        for (let i = 0; i < input.files.length; i++) {
            if (input.files && input.files[i]) {
                var extension = input.files[i].name.split('.').pop().toLowerCase();
                var customeclass = '';
                rendom_number = Math.floor((Math.random() * 100) + 1);
                customeclass = extension+rendom_number;
                var reader = new FileReader();
                reader.fileName = input.files[i].name;
                reader.onload = function(e) {
                    
                    var filename = e.target.fileName;
                    var attachment_url = e.target.result;
                    // Get Uploaded Image HTML BOX
                    const imageHTML = uploadedAttachmentHTML(customeclass, extension);
                    $(input).closest('.upload-attachments-wrap').find('.attachments-prev ').prepend(imageHTML);
                }

                reader.readAsDataURL(input.files[0]);
                resp = customeclass;
            } else {
                alert("Sorry - you're browser doesn't support the FileReader API");
            }
        }

        return resp;
    }
    function uploadedAttachmentHTML(customeclass, extension) {
        let html = '';
        html += '<div class="rem-attachment-box" style="width: 20%;height: auto;">';
        html += '<span class="file-type-icon '+extension+'" filetype="'+extension+'"><span class="fileCorner"></span></span>';
        html += '<span class="dashicons dashicons-dismiss rem-media-delete" data-fileinput="'+customeclass+'">';  
        html += '</div>';

        return html;
    }

    jQuery('.thumbs-prev').on('click', '.dashicons-dismiss', function() {
        jQuery(this).parent('div').remove();
        var inputclass = $(this).data('fileinput');
        inputclass = '.'+inputclass;
        $(inputclass).val('');
        $(inputclass).closest('label').show();
    }); 
    jQuery('.attachments-prev').on('click', '.dashicons-dismiss', function() {
        jQuery(this).parent('div').remove();
        var inputclass = $(this).data('fileinput');
        inputclass = '.'+inputclass;
        $(inputclass).val('');
        $(inputclass).closest('label').show();
    });
    
    jQuery('#create-property-guest-user').submit(function(event){
        event.preventDefault();
        var $form = $(this);
        var $notice = $form.find('.creating-prop');
        var $button = $form.find('#form-submit');
        var content;

        function showNotice(type, message) {
            $notice.removeClass('alert-info alert-success alert-danger').addClass('alert-' + type).show();
            $notice.find('.msg').html(message);
        }

        function showError(message) {
            showNotice('danger', message || rem_guest_vars.error_message);
            $button.prop('disabled', false);
            // A captcha answer works only once
            if (window.grecaptcha && $form.find('.g-recaptcha').length) {
                window.grecaptcha.reset();
            }
        }

        if (jQuery("#wp-rem-content-wrap").hasClass("tmce-active")){
            content = tinyMCE.get('rem-content').getContent();
        }else{
            content = $('#rem-content').val();
        }

        var fd = new FormData(this);
        fd.set("content", content);
        fd.set("action", 'rem_guest_create_pro_ajax');

        function send(isRetry) {
            fd.set("rem_guest_nonce", rem_guest_vars.nonce);
            $.ajax({
                url: $form.data('ajaxurl'),
                data: fd,
                processData: false,
                contentType: false,
                dataType: 'json',
                type: 'POST',
                success: function(resp){
                    if (resp && resp.status === 'expired' && !isRetry) {
                        rem_guest_vars.nonce = resp.nonce;
                        send(true);
                        return;
                    }
                    if (!resp || resp.status !== 'success') {
                        showError(resp && resp.message);
                        return;
                    }
                    showNotice('success', resp.message);
                    if (resp.redirect) {
                        window.location = resp.redirect;
                    }
                },
                error: function(){
                    showError();
                }
            });
        }

        $button.prop('disabled', true);
        showNotice('info', rem_guest_vars.wait_message);
        send(false);
    });
});
