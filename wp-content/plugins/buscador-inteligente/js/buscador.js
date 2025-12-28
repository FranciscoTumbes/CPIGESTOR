jQuery(document).ready(function($) {
    $('#bi-search-input').on('keyup', function() {
        var searchTerm = $(this).val();
        if (searchTerm.length > 2) {
            $.ajax({
                url: bi_ajax.ajaxurl,
                 type: 'GET',
                /*type: 'POST',*/
                data: { action: 'bi_busqueda', query: searchTerm },
                success: function(data) {
                    $('#bi-search-results').html(data);
                }
            });
        } else {
            $('#bi-search-results').html('');
        }
    });
});
