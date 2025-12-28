document.addEventListener("DOMContentLoaded", function(){ window.addEventListener( 'load', function() {
	UAGBButtonChild.init( '.uagb-block-c04d2848' );
});
window.addEventListener( 'load', function() {
	UAGBButtonChild.init( '.uagb-block-fce3ab2c' );
});
window.addEventListener( 'load', function() {
	UAGBButtonChild.init( '.uagb-block-f1223475' );
});
window.addEventListener( 'load', function() {
	UAGBButtonChild.init( '.uagb-block-6aed839b' );
});
window.addEventListener( 'load', function() {
	UAGBButtonChild.init( '.uagb-block-33c04d11' );
});
window.addEventListener( 'load', function() {
	UAGBButtonChild.init( '.uagb-block-9bf9ee52' );
});
window.addEventListener( 'load', function() {
	UAGBButtonChild.init( '.uagb-block-8122e57c' );
});
window.addEventListener( 'load', function() {
	UAGBButtonChild.init( '.uagb-block-5fc0f786' );
});
window.addEventListener( 'load', function() {
	UAGBButtonChild.init( '.uagb-block-8b9fba73' );
});
window.addEventListener( 'DOMContentLoaded', function() {
	UAGBInlineNotice.init( {"c_id":null,"cookies":false,"close_cookie_days":1,"noticeDismiss":"","icon":"rectangle-xmark"}, '.uagb-block-88be8e4d' );
});
var ssLinksParent = document.querySelector( '.uagb-block-c56fcd7f' );
ssLinksParent?.addEventListener( 'keyup', function ( e ) {
var link = e.target.closest( '.uagb-ss__link' );
if ( link && e.keyCode === 13 ) {
	handleSocialLinkClick( link );
}
});

ssLinksParent?.addEventListener( 'click', function ( e ) {
var link = e.target.closest( '.uagb-ss__link' );
if ( link ) {
	handleSocialLinkClick( link );
}
});

function handleSocialLinkClick( link ) {
var social_url = link.dataset.href;
var target = "";
if ( social_url == "mailto:?body=" ) {
	target = "_self";
}
var request_url = "";
if ( social_url.indexOf("/pin/create/link/?url=") !== -1 ) {
	request_url = social_url + encodeURIComponent( window.location.href ) + "&media=" + '';
} else {
	request_url = social_url + encodeURIComponent( window.location.href );
}
window.open( request_url, target );
}
 });