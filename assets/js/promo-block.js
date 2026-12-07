/* MD Concours – bloc « Mise en avant d'un concours » (éditeur). Sans compilation. */
(function (wp) {
	'use strict';
	if (!wp || !wp.blocks) { return; }
	var el = wp.element.createElement;
	var D = window.MDC_PROMO_BLOCK || { contests: [], i18n: {} };
	var T = D.i18n || {};
	var Inspector = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var C = wp.components;
	var SSR = wp.serverSideRender;

	wp.blocks.registerBlockType('md-concours/promo', {
		apiVersion: 2,
		title: T.title || 'Giveaway promotion',
		description: T.description || '',
		icon: 'awards',
		category: 'widgets',
		keywords: ['concours', 'giveaway', 'contest', 'promo'],
		attributes: {
			contest: { type: 'string', default: 'auto' },
			layout: { type: 'string', default: 'banner' },
			button: { type: 'string', default: '' }
		},
		supports: { html: false, align: ['wide', 'full'] },
		edit: function (props) {
			var a = props.attributes, set = props.setAttributes;
			return el('div', useBlockProps(), [
				el(Inspector, { key: 'i' },
					el(C.PanelBody, { title: T.title || '' }, [
						el(C.SelectControl, { key: 'c', label: T.contest, value: a.contest, options: D.contests, onChange: function (v) { set({ contest: v }); } }),
						el(C.SelectControl, { key: 'l', label: T.layout, value: a.layout, options: [{ value: 'banner', label: T.banner }, { value: 'card', label: T.card }], onChange: function (v) { set({ layout: v }); } }),
						el(C.TextControl, { key: 'b', label: T.button, value: a.button, onChange: function (v) { set({ button: v }); } })
					])
				),
				el(C.Disabled, { key: 'p' }, el(SSR, { block: 'md-concours/promo', attributes: a }))
			]);
		},
		save: function () { return null; }
	});
})(window.wp);
