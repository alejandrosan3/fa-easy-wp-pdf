/* FA Certificates for LearnDash: media picker for logo fields. */
jQuery(function ($) {
	$(document).on('click', '.faldc-media-pick', function (e) {
		e.preventDefault();
		var $box = $(this).closest('.faldc-media');
		var frame = wp.media({ multiple: false, library: { type: 'image' } });
		frame.on('select', function () {
			var a = frame.state().get('selection').first().toJSON();
			var src = (a.sizes && a.sizes.medium) ? a.sizes.medium.url : a.url;
			$box.find('input').val(a.id);
			$box.find('img').attr('src', src).show();
		});
		frame.open();
	});
	$(document).on('click', '.faldc-media-clear', function (e) {
		e.preventDefault();
		var $box = $(this).closest('.faldc-media');
		$box.find('input').val('0');
		$box.find('img').attr('src', '').hide();
	});
});
