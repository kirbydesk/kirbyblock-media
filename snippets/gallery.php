<?php

// The gallery: its images in the display chosen (grid, masonry, one large),
// the format (not the masonry: each image its own), the images per row per
// screen size, the first ones only (the rest behind "Show all"). Each image
// as anywhere (snippet image: crop, focus, description, the media's
// corners); enlargeable ones (all, none or each image's own setting) share one lightbox,
// their caption there only.

$defaults = pwConfig::load('pwmedia')['defaults'];
$files    = $content->gallery()->toFiles()->filterBy('type', 'image');

if ($files->count() > 0):

	$display = $content->gallerydisplay()->or($defaults['display-gallery'] ?? 'grid')->value();
	$display = in_array($display, ['grid', 'masonry', 'featured'], true) ? $display : 'grid';
	$ratio   = $display === 'masonry' ? null : $content->galleryratio()->or($defaults['ratio-gallery'] ?? '3/2')->value();
	$perRow  = [];
	foreach (['sm', 'md', 'lg', 'xl'] as $bp):
		$perRow[] = '--pwmedia-perrow-' . $bp . ':' . max(1, (int) $content->content()->get('columns' . $bp)->or($defaults['perrow-' . $bp . '-gallery'] ?? 3)->value());
	endforeach;
	// enlarging: none, all, or as set on each image
	$zoom    = $content->galleryzoom()->or($defaults['zoom-gallery'] ?? 'none')->value();
	// the first ones only: "limit" (as the panel shows it: no choice yet –
	// all)
	$limit   = $content->gallerylimit()->value() === 'limit';
	$visible = $limit ? (int) $content->galleryvisible()->value() : 0;
	$hiding  = $visible > 0 && $files->count() > $visible;
	$id      = 'pwmedia-gallery-' . $content->id();

	$radius = [
		'radius'            => $content->mediaradius()->value(),
		'radiusTopLeft'     => $content->radiustopleft()->toBool(),
		'radiusTopRight'    => $content->radiustopright()->toBool(),
		'radiusBottomLeft'  => $content->radiusbottomleft()->toBool(),
		'radiusBottomRight' => $content->radiusbottomright()->toBool(),
	];

	echo '<div data-field="gallery" id="' . $id . '" data-display="' . $display . '" style="' . implode(';', $perRow) . '">' . "\n";

	foreach ($files->values() as $n => $file):
		$large = $display === 'featured' && $n === 0;
		echo '<div data-gallery-item' . ($large ? ' data-large' : '') . ($hiding && $n >= $visible ? ' data-more hidden' : '') . '>';
		snippet('image', array_merge([
			'file'          => new Kirby\Content\Field($file->parent(), 'image', $file->uuid()?->toString() ?? $file->id()),
			'size'          => 'fullscreen',
			'alignment'     => 'left',
			'format'        => $ratio,
			'lightboxGroup' => $id,
			'noCaption'     => true,
			'noZoom'        => $zoom === 'none',
			'forceZoom'     => $zoom === 'all',
			'sizes'         => $large ? '(min-width: 768px) 50vw, 100vw' : '(min-width: 1024px) 33vw, 50vw',
		], $radius));
		echo '</div>' . "\n";
	endforeach;

	echo '</div>' . "\n";

	// the others: shown on a click (once per page: the script)
	if ($hiding):
		echo '<p data-gallery-more><button type="button" data-for="' . $id . '">'
			. esc(tt('kirbyblock-media.more', null, ['count' => $files->count()])) . '</button></p>' . "\n";

		static $moreScript = false;
		if (!$moreScript):
			$moreScript = true;
			echo '<script>document.addEventListener("click",function(e){var b=e.target.closest("[data-gallery-more] button");if(!b)return;document.querySelectorAll("#"+b.dataset.for+" [data-more]").forEach(function(i){i.hidden=false});b.closest("[data-gallery-more]").remove()});</script>' . "\n";
		endif;
	endif;

endif;
