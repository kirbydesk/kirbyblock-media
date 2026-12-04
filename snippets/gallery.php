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

	// the media's corners: their own fields, else the block's from before
	$corner = function (string $name) use ($content): bool {
		$own = $content->content()->get('mediaradius' . $name);
		return $own->isNotEmpty() ? $own->toBool() : $content->content()->get('radius' . $name)->toBool();
	};
	$radius = [
		'radius'            => $content->mediaradius()->value(),
		'radiusTopLeft'     => $corner('topleft'),
		'radiusTopRight'    => $corner('topright'),
		'radiusBottomLeft'  => $corner('bottomleft'),
		'radiusBottomRight' => $corner('bottomright'),
	];

	// effects (tab "Effects"): each image appears (one after the other or as
	// a wave), the others dimmed on hover; hover, caption and the large one's
	// motion on the images themselves
	$fx       = fn (string $field) => (string) $content->content()->get($field)->value();
	$fxAppear = in_array($fx('effectappear'), ['fade', 'focus', 'reveal'], true) ? $fx('effectappear') : '';
	$fxImage  = ['hover' => $fx('effecthover'), 'caption' => $fx('effectcaption'), 'lightbox' => $fx('effectlightbox')];

	echo '<div data-field="gallery" id="' . $id . '" data-display="' . $display . '"'
		. ($fxAppear !== '' ? ' data-fx-order="' . ($fx('effectorder') === 'wave' ? 'wave' : 'sequence') . '"' : '')
		. ($fx('effectdim') === 'on' ? ' data-fx-dim' : '')
		. ($fx('effectslide') === 'swipe' ? ' data-fx-slide' : '')
		. ($fx('effectthumbs') === 'on' ? ' data-fx-thumbs' : '')
		. ' style="' . implode(';', $perRow) . '">' . "\n";

	foreach ($files->values() as $n => $file):
		$large = $display === 'featured' && $n === 0;
		echo '<div data-gallery-item' . ($large ? ' data-large' : '') . ($hiding && $n >= $visible ? ' data-more hidden' : '') . ($fxAppear !== '' ? ' data-fx-appear="' . $fxAppear . '"' : '') . '>';
		snippet('image', array_merge([
			'file'          => new Kirby\Content\Field($file->parent(), 'image', $file->uuid()?->toString() ?? $file->id()),
			'size'          => 'fullscreen',
			'alignment'     => 'left',
			'format'        => $ratio,
			'lightboxGroup' => $id,
			'noCaption'     => $fxImage['caption'] !== 'on',
			'effects'       => $fxImage + ['motion' => $large ? $fx('effectmotiongallery') : ''],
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
			echo '<script>document.addEventListener("click",function(e){var b=e.target.closest("[data-gallery-more] button");if(!b)return;document.querySelectorAll("#"+b.dataset.for+" [data-more]").forEach(function(i,n){i.hidden=false;if(!i.hasAttribute("data-fx-appear")){i.style.setProperty("--fx-delay",n*70+"ms");i.classList.add("fx-more")}});b.closest("[data-gallery-more]").remove();document.dispatchEvent(new Event("pw:fx-watch"))});</script>' . "\n";
		endif;
	endif;

endif;
