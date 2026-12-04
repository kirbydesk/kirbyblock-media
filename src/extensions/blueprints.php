<?php

// the media types: all, or those the Project Wizard allows
$mediaTypes = fn ($allowed) => array_values(array_filter(
	array_map(fn ($type) => ['value' => $type, 'text' => ['*' => 'pw.option.' . $type], 'icon' => ['image' => 'image', 'slideshow' => 'images', 'video' => 'video', 'gallery' => 'grid'][$type]], ['image', 'slideshow', 'video', 'gallery']),
	fn ($option) => !is_array($allowed) || $allowed === [] || in_array($option['value'], $allowed, true)
));

// the gallery's images per row at a screen size (start value: Project Wizard)
$perRow = fn (string $bp, $default) => [
	'label'    => 'kirbyblock-media.perrow',
	'type'     => 'toggles',
	'required' => true,
	'default'  => (string) $default,
	'options'  => array_map(fn ($n) => ['value' => (string) $n, 'text' => (string) $n], [1, 2, 3, 4, 5]),
	'when'     => ['mediaType' => 'gallery'],
];

// an effect's choice (tab "Effects"): its options, start value from the
// Project Wizard (Media › Start values › Effects), never required (older
// blocks have none: no effect)
$effect = fn (string $name, array $options, $default, array $show = []) => array_merge([
	'label'   => 'pw.' . $name,
	'type'    => 'toggles',
	'default' => $default,
	'width'   => '1/2',
	'options' => array_map(fn ($option) => ['value' => $option, 'text' => ['*' => 'pw.' . $name . '.' . $option]], $options),
], $show);

return [
	'blocks/pwmedia' => pwBlueprint::main('pwmedia', fn($cfg) => [
		'name' => 'kirbyblock-media.name',
		'icon' => 'images',
		'contentFields' => array_merge(
			pwBlueprint::stdContent($cfg, ['tagline', 'heading', 'editor']),
			[
				'mediaAlignment' => [
					'type'          => 'pwalign',
					'align'         => $cfg['fields']['align-media'],
					'default'       => $cfg['fields']['align-media'],
					'alignOptions'  => $cfg['field-options']['media']['align'] ?? null,
					'alwaysVisible' => true,
					// (the gallery: as wide as the block)
					'unless'        => ['mediaType' => 'gallery', 'mediaWidth' => 'edge'],
				],
				// start values from the Project Wizard (settings.json content.media)
				// (the gallery: this block only, not the multicolumn's media; the
				// types as the Project Wizard allows them)
				'mediaType' => [
					'extends' => 'pagewizard/fields/media-type',
					'default' => $cfg['fields']['type-media'] ?? 'image',
					'options' => $mediaTypes($cfg['field-options']['media']['type'] ?? null),
					'width'   => '2/3',
				],
				// in the grid, or out of it to the block's edges (as wide as
				// the content or – block size full screen – the screen); the
				// intro stays in the grid
				'mediaWidth' => [
					'label'    => 'kirbyblock-media.width',
					'type'     => 'pwchoice',
					'default'  => $cfg['fields']['width-media'] ?? 'grid',
					'required' => true,
					// (a choice stays chosen: no click to empty it)
					'reset'    => false,
					'width'    => '1/3',
					'options' => [
						['value' => 'grid', 'text' => ['*' => 'kirbyblock-media.width.grid']],
						['value' => 'edge', 'text' => ['*' => 'kirbyblock-media.width.edge']],
					],
				],
				'mediaSize' => [
					'extends' => 'pagewizard/fields/media-size',
					'default' => $cfg['fields']['size-media'] ?? 'small',
					'unless'  => ['mediaType' => 'gallery', 'mediaWidth' => 'edge'],
				],
				// the gallery's enlarging (none, all, or as set on each image): where
				// the size is for the other types, beside the corners' style
				'galleryZoom' => [
					'label'    => 'kirbyblock-media.zoom',
					'help'     => 'kirbyblock-media.zoom.help',
					'type'     => 'pwchoice',
					'default'  => $cfg['fields']['zoom-gallery'] ?? 'none',
					'required' => true,
					'reset'    => false,
					'width'    => '1/2',
					'options'  => array_map(fn ($zoom) => ['value' => $zoom, 'text' => ['*' => 'kirbyblock-media.zoom.' . $zoom]], ['none', 'all', 'image']),
					'when'     => ['mediaType' => 'gallery'],
				],
				'mediaRadius' => array_filter([
					'extends' => 'pagewizard/fields/media-radius',
					// "none": no corner style chosen
					'default' => ($cfg['fields']['radius-media'] ?? 'none') === 'none' ? null : $cfg['fields']['radius-media'],
				], fn($v) => $v !== null),
				// the media's corners (their own names – the block's corners in
				// the tab "Layout" are radiusTopLeft …; blocks saved before keep
				// theirs: see PwblocksField and snippets/media.php)
				'mediaRadiusTopLeft' => [
					'extends' => 'pagewizard/fields/toggle',
					'default' => $cfg['fields']['radius-top-left-media'] ?? false,
					'label'   => 'pw.field.radius-top-left',
					'when'    => ['mediaRadius' => 'custom']
				],
				'mediaRadiusTopRight' => [
					'extends' => 'pagewizard/fields/toggle',
					'default' => $cfg['fields']['radius-top-right-media'] ?? false,
					'label'   => 'pw.field.radius-top-right',
					'when'    => ['mediaRadius' => 'custom']
				],
				'mediaRadiusBottomLeft' => [
					'extends' => 'pagewizard/fields/toggle',
					'default' => $cfg['fields']['radius-bottom-left-media'] ?? false,
					'label'   => 'pw.field.radius-bottom-left',
					'when'    => ['mediaRadius' => 'custom']
				],
				'mediaRadiusBottomRight' => [
					'extends' => 'pagewizard/fields/toggle',
					'default' => $cfg['fields']['radius-bottom-right-media'] ?? false,
					'label'   => 'pw.field.radius-bottom-right',
					'when'    => ['mediaRadius' => 'custom']
				],
				'image' => [
					'extends' => 'pagewizard/fields/image',
					'uploads' => 'pwImage',
					'query'   => 'page.images.template("pwImage")',
					'when'    => ['mediaType' => 'image']
				],
				'slideshow' => [
					'extends' => 'pagewizard/fields/images',
					'uploads' => 'pwImage',
					'query'   => 'page.images.template("pwImage")',
					'when'    => ['mediaType' => 'slideshow']
				],
				'videoSource' => [
					'extends' => 'pagewizard/fields/video-source',
					'when'    => ['mediaType' => 'video']
				],
				'videoUrl' => [
					'extends' => 'pagewizard/fields/video-url',
					'when'    => ['mediaType' => 'video', 'videoSource' => 'external']
				],
				'video' => [
					'extends' => 'pagewizard/fields/video',
					'uploads' => 'pwVideo',
					'query'   => 'page.files.template("pwVideo")',
					'when'    => ['mediaType' => 'video', 'videoSource' => 'internal']
				],
				// the gallery: its display, format (not the masonry: each image
				// its own), the first ones shown, images per row per screen size
				// (not the masonry), then the images
				'galleryDisplay' => [
					'label'    => 'kirbyblock-media.display',
					'type'     => 'toggles',
					'default'  => $cfg['fields']['display-gallery'] ?? 'grid',
					'required' => true,
					'options'  => array_map(fn ($display) => ['value' => $display, 'text' => ['*' => 'kirbyblock-media.display.' . $display]], ['grid', 'masonry', 'featured']),
					'when'     => ['mediaType' => 'gallery'],
				],
				'galleryRatio' => [
					'label'    => 'kirbyblock-media.ratio',
					'type'     => 'toggles',
					'default'  => $cfg['fields']['ratio-gallery'] ?? '3/2',
					'required' => true,
					'width'    => '1/2',
					'options'  => array_map(fn ($ratio) => ['value' => $ratio, 'text' => str_replace('/', ':', $ratio)], ['3/2', '4/3', '1/1', '3/4', '16/9']),
					'when'     => ['mediaType' => 'gallery'],
					'unless'   => ['galleryDisplay' => 'masonry'],
				],
				// all images or the first ones only (the others behind "Show
				// all"), then how many
				'galleryLimit' => [
					'label'    => 'kirbyblock-media.limit',
					'type'     => 'pwchoice',
					'default'  => 'all',
					'required' => true,
					// (a choice stays chosen: no click to empty it)
					'reset'    => false,
					'options' => [
						['value' => 'all',   'text' => ['*' => 'kirbyblock-media.limit.all']],
						['value' => 'limit', 'text' => ['*' => 'kirbyblock-media.limit.limit']],
					],
					'width'   => '1/4',
					'when'    => ['mediaType' => 'gallery'],
				],
				'galleryVisible' => [
					'label' => 'kirbyblock-media.visible',
					'type'  => 'number',
					'min'   => 1,
					'step'  => 1,
					'width' => '1/4',
					'when'  => ['mediaType' => 'gallery', 'galleryLimit' => 'limit'],
				],
				'headlinePerRow' => [
					'type'   => 'pwbreakpoints',
					'label'  => 'kirbyblock-media.perrow',
					'group'  => 'columns',
					'when'   => ['mediaType' => 'gallery'],
					'unless' => ['galleryDisplay' => 'masonry'],
				],
				'columnsSm' => $perRow('sm', $cfg['fields']['perrow-sm-gallery'] ?? '2'),
				'columnsMd' => $perRow('md', $cfg['fields']['perrow-md-gallery'] ?? '2'),
				'columnsLg' => $perRow('lg', $cfg['fields']['perrow-lg-gallery'] ?? '3'),
				'columnsXl' => $perRow('xl', $cfg['fields']['perrow-xl-gallery'] ?? '4'),
				'gallery' => [
					'extends' => 'pagewizard/fields/images',
					'label'   => 'kirbyblock-media.images',
					'uploads' => 'pwImage',
					'query'   => 'page.images.template("pwImage")',
					'when'    => ['mediaType' => 'gallery']
				],
			]
		),
		// the effects: appear for all types; hover, caption and motion for
		// images (the slideshow: the camera move only); the gallery's order,
		// the others dimmed, the large one's motion
		'extraTabs' => [
			'effects' => [
				'label'  => 'pw.tab.effects',
				'fields' => [
					'headlineEffects'       => ['extends' => 'pagewizard/headlines/effects'],
					'effectAppear'          => $effect('effect-appear', ['none', 'fade', 'focus', 'reveal'], $cfg['defaults']['effect-appear'] ?? 'none'),
					'effectHover'           => $effect('effect-hover', ['none', 'zoom', 'gray', 'tilt'], $cfg['defaults']['effect-hover'] ?? 'none', ['unless' => ['mediaType' => ['slideshow', 'video']]]),
					'effectCaption'         => $effect('effect-caption', ['off', 'on'], $cfg['defaults']['effect-caption'] ?? 'off', ['unless' => ['mediaType' => ['slideshow', 'video']]]),
					'effectLightbox'        => $effect('effect-lightbox', ['fade', 'grow'], $cfg['defaults']['effect-lightbox'] ?? 'fade', ['unless' => ['mediaType' => ['slideshow', 'video']]]),
					'effectMotion'          => $effect('effect-motion', ['none', 'kenburns', 'parallax'], $cfg['defaults']['effect-motion'] ?? 'none', ['when' => ['mediaType' => 'image']]),
					'effectMotionSlideshow' => $effect('effect-motion', ['none', 'kenburns'], ($cfg['defaults']['effect-motion'] ?? 'none') === 'kenburns' ? 'kenburns' : 'none', ['when' => ['mediaType' => 'slideshow']]),
					'effectOrder'           => $effect('effect-order', ['sequence', 'wave'], $cfg['defaults']['effect-order'] ?? 'sequence', ['when' => ['mediaType' => 'gallery']]),
					'effectDim'             => $effect('effect-dim', ['off', 'on'], $cfg['defaults']['effect-dim'] ?? 'off', ['when' => ['mediaType' => 'gallery']]),
					'effectSlide'           => $effect('effect-slide', ['fade', 'swipe'], $cfg['defaults']['effect-slide'] ?? 'fade', ['when' => ['mediaType' => 'gallery']]),
					'effectThumbs'          => $effect('effect-thumbs', ['off', 'on'], $cfg['defaults']['effect-thumbs'] ?? 'off', ['when' => ['mediaType' => 'gallery']]),
					'effectMotionGallery'   => $effect('effect-motion-gallery', ['none', 'kenburns', 'parallax'], $cfg['defaults']['effect-motion'] ?? 'none', ['when' => ['mediaType' => 'gallery', 'galleryDisplay' => 'featured']]),
				],
			],
		],
	]),
];
