(function ( $ ) {

    var importing = false;

    $('body').on('click', '#automatorwp-import-automation-button', function(e) {
        e.preventDefault();

        if( importing ) {
            return;
        }

        importing = true;
        $(this).prop('disabled', true);

        var request = window.location.search.replace( /^\?/, '' );

        $('.automatorwp-import-automation-preview').hide();
        $('.automatorwp-import-automation-status').show();

        $.ajax({
            url: ajaxurl,
            method: 'POST',
            data: {
                action: 'automatorwp_import_automation_from_url',
                nonce: automatorwp_import_automation.nonce,
                request: request
            },
            success: function( response ) {

                $('.automatorwp-import-automation-loader').hide();
                $('.automatorwp-import-automation-icon-default').hide();

                if( response && response.success ) {

                    $('.automatorwp-import-automation-icon-success').show();

                    // Show the success message
                    $('.automatorwp-import-automation-text')
                        .addClass('automatorwp-import-automation-success')
                        .text( response.data.message );

                    // Redirect to the new automation
                    if( response.data && typeof response.data.redirect_url === 'string' && response.data.redirect_url.length ) {
                        window.location.href = response.data.redirect_url;
                    }
                } else {

                    var errorMessage = ( response && typeof response.data === 'string' )
                        ? response.data
                        : automatorwp_import_automation.error_message;

                    $('.automatorwp-import-automation-icon-error').show();

                    // Show the error message
                    $('.automatorwp-import-automation-text')
                        .addClass('automatorwp-import-automation-error')
                        .text( errorMessage );
                }
            },
            error: function() {

                $('.automatorwp-import-automation-loader').hide();
                $('.automatorwp-import-automation-icon-default').hide();
                $('.automatorwp-import-automation-icon-error').show();

                // Show the error message
                $('.automatorwp-import-automation-text')
                    .addClass('automatorwp-import-automation-error')
                    .text( automatorwp_import_automation.error_message );
            }
        });
    });

})( jQuery );
