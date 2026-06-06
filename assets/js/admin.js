(function ($) {
    'use strict';

    var PLATFORM_HELP = {
        whatsapp: 'Enter your full phone number in international format (e.g. 15551234567). No plus signs, zeroes, or hyphens.',
        phone:    'Enter the phone number to call (e.g. +15551234567 or 555-123-4567).',
        email:    'Enter the recipient email address (e.g. support@example.com).',
        custom:   'Enter the destination URL (e.g. https://example.com/contact).'
    };

    var PLATFORM_SVGS = {
        whatsapp: '<path d="M12.012 2c-5.506 0-9.988 4.482-9.988 9.988 0 1.761.46 3.475 1.332 4.988L2 22l5.176-1.357c1.467.801 3.118 1.223 4.832 1.223 5.506 0 9.988-4.482 9.988-9.988C22 6.482 17.518 2 12.012 2zm6.757 14.186c-.277.781-1.611 1.432-2.222 1.5-1.121.123-2.617-.674-4.836-1.59-3.418-1.412-5.632-4.9-5.803-5.132-.171-.231-1.378-1.83-1.378-3.491 0-1.662.871-2.48 1.183-2.813.312-.333.684-.416.912-.416.228 0 .456.002.656.012.213.01.5.011.783.693.307.74.871 2.128.948 2.284.077.156.129.338.026.546-.103.208-.156.338-.307.513-.151.175-.317.391-.453.525-.152.149-.311.312-.132.618.179.306.8 1.303 1.714 2.118 1.177 1.05 2.167 1.374 2.474 1.528.307.153.487.129.668-.078.181-.208.784-.912.992-1.224.208-.312.416-.26.699-.156.284.104 1.802.85 2.11 1.004.308.154.513.23.587.356.074.126.074.728-.203 1.509z"/>',
        phone:    '<path d="M20 15.5c-1.25 0-2.45-.2-3.57-.57a1.02 1.02 0 0 0-1.02.24l-2.2 2.2a15.04 15.04 0 0 1-6.59-6.59l2.2-2.2a1 1 0 0 0 .25-1.02C8.7 6.45 8.5 5.25 8.5 4c0-.55-.45-1-1-1H4c-.55 0-1 .45-1 1 0 9.39 7.61 17 17 17 .55 0 1-.45 1-1v-3.5c0-.55-.45-1-1-1z"/>',
        email:    '<path d="M20 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/>',
        custom:   '<path d="M3.9 12c0-1.71 1.39-3.1 3.1-3.1h4V7H7c-2.76 0-5 2.24-5 5s2.24 5 5 5h4v-1.9H7c-1.71 0-3.1-1.39-3.1-3.1zM8 13h8v-2H8v2zm9-6h-4v1.9h4c1.71 0 3.1 1.39 3.1 3.1s-1.39 3.1-3.1 3.1h-4V17h4c2.76 0 5-2.24 5-5s-2.24-5-5-5z"/>'
    };

    function hexToRgba(hex, alpha) {
        hex = hex.replace('#', '');
        if (hex.length === 3) {
            hex = hex[0]+hex[0]+hex[1]+hex[1]+hex[2]+hex[2];
        }
        var r = parseInt(hex.substring(0,2), 16);
        var g = parseInt(hex.substring(2,4), 16);
        var b = parseInt(hex.substring(4,6), 16);
        return 'rgba('+r+','+g+','+b+','+alpha+')';
    }

    function updatePreview() {
        var platform  = $('#fcta_platform_type').val() || 'whatsapp';
        var color     = $('#fcta_button_color').val() || '#25d366';
        var label     = $('#fcta_button_label').val();
        var position  = $('input[name="floating_cta_settings[position]"]:checked').val() || 'bottom-right';
        var size      = parseInt($('#fcta_button_size').val(), 10) || 60;
        var anim      = $('#fcta_animation_style').val() || 'none';
        var labelVis  = $('input[name="floating_cta_settings[label_visible]"]:checked').val() || 'always';

        var previewSize = Math.round(size * (52 / 60));

        var $btn = $('#fcta-preview-btn');
        $btn.removeClass('pos-bottom-right pos-bottom-left anim-pulse anim-wiggle anim-scale label-hover label-hidden');
        $btn.addClass('pos-' + position);
        if (anim !== 'none') { $btn.addClass('anim-' + anim); }
        if (labelVis === 'hover') { $btn.addClass('label-hover'); }
        if (labelVis === 'hidden') { $btn.addClass('label-hidden'); }

        $('#fcta-preview-circle').css('background-color', color);
        $btn[0].style.setProperty('--fcta-preview-pulse', hexToRgba(color, 0.45));

        $('#fcta-preview-icon').html(PLATFORM_SVGS[platform] || PLATFORM_SVGS.custom);

        var $lbl = $('#fcta-preview-label');
        if (label && labelVis !== 'hidden') {
            $lbl.text(label).show();
        } else {
            $lbl.text('').hide();
        }

        $('#fcta-preview-circle').css({ width: previewSize + 'px', height: previewSize + 'px' });
        $('#fcta-preview-icon').css({ width: Math.round(previewSize * 0.5) + 'px', height: Math.round(previewSize * 0.5) + 'px' });
    }

    $(function () {

        // Color Picker
        $('.wp-color-picker-field').wpColorPicker({
            change: function () { setTimeout(updatePreview, 10); },
            clear: function () { setTimeout(updatePreview, 10); }
        });

        // Tab switching
        $(document).on('click', '.fcta-tab-btn', function () {
            var target = $(this).data('tab');
            $('.fcta-tab-btn').removeClass('is-active');
            $('.fcta-tab-panel').removeClass('is-active');
            $(this).addClass('is-active');
            $('#fcta-tab-' + target).addClass('is-active');
        });

        // Platform help text
        $(document).on('change', '#fcta_platform_type', function () {
            $('#fcta_contact_value_help').text(PLATFORM_HELP[$(this).val()] || '');
            updatePreview();
        });

        // Range slider readout
        $(document).on('input change', '#fcta_button_size', function () {
            $('#fcta_button_size_val').text($(this).val() + 'px');
            updatePreview();
        });

        // Mobile breakpoint conditional row
        function toggleBreakpointRow() {
            if ($('#fcta_mobile_only').is(':checked')) {
                $('#fcta-breakpoint-row').removeClass('fcta-hidden');
            } else {
                $('#fcta-breakpoint-row').addClass('fcta-hidden');
            }
        }
        $(document).on('change', '#fcta_mobile_only', toggleBreakpointRow);
        toggleBreakpointRow();

        // General field changes -> update preview
        $(document).on(
            'change input',
            '#fcta_button_label, #fcta_animation_style, input[name="floating_cta_settings[position]"], input[name="floating_cta_settings[label_visible]"]',
            updatePreview
        );

        updatePreview();
    });

})(jQuery);
