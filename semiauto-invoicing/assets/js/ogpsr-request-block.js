/**
 * Block "Request a quote" in the editor. The forms and their preview come from the shop (REST), the website prints the block with PHP.
 */
( function ( blocks, blockEditor, components, element, i18n, apiFetch ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;
	var loading = null;

	/**
	 * Gets the forms once for all blocks and previews of this page. After a failure the next call asks again.
	 *
	 * @return {Promise} Forms.
	 */
	function loadForms() {
		if ( ! loading ) {
			loading = apiFetch( { path: '/semiauto-invoicing/v1/request-forms' } );
			loading.catch( function () {
				loading = null;
			} );
		}
		return loading;
	}

	/**
	 * Text with its line breaks, as the website prints it.
	 *
	 * @param {string} text Text.
	 * @return {Array} Lines with breaks between them.
	 */
	function withBreaks( text ) {
		var parts = [];
		text.split( '\n' ).forEach( function ( line, index ) {
			if ( index ) {
				parts.push( el( 'br', { key: index } ) );
			}
			parts.push( line );
		} );
		return parts;
	}

	blocks.registerBlockType( 'semiauto-invoicing/request-quote', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var state      = element.useState( null );
			var forms      = state[ 0 ];
			var setForms   = state[ 1 ];
			var failure    = element.useState( '' );
			var attempt    = element.useState( 0 );
			var form       = null;
			var preview    = null;

			element.useEffect( function () {
				var isShown = true;
				loadForms().then( function ( answer ) {
					if ( isShown ) {
						setForms( answer );
					}
				} ).catch( function ( error ) {
					if ( isShown ) {
						failure[ 1 ]( error.message || __( 'The form could not be loaded.', 'semiauto-invoicing' ) );
					}
				} );
				return function () {
					isShown = false;
				};
			}, [ attempt[ 0 ] ] );

			if ( forms ) {
				form = forms.filter( function ( item ) {
					return item.id === attributes.form;
				} )[ 0 ] || forms[ 0 ];
			}
			if ( '' !== failure[ 0 ] ) {
				preview = el( components.Placeholder, { icon: 'feedback', label: __( 'Request a quote', 'semiauto-invoicing' ), instructions: failure[ 0 ] },
					el( components.Button, {
						variant: 'secondary',
						onClick: function () {
							failure[ 1 ]( '' );
							attempt[ 1 ]( attempt[ 0 ] + 1 );
						}
					}, __( 'Try again', 'semiauto-invoicing' ) )
				);
			} else if ( ! form ) {
				preview = el( components.Placeholder, { icon: 'feedback', label: __( 'Request a quote', 'semiauto-invoicing' ) }, el( components.Spinner ) );
			} else {
				preview = el( element.Fragment, null,
					attributes.showTitle ? el( 'h2', { className: 'ogpsr-rf__title' }, form.title ) : null,
					attributes.showIntro ? el( 'p', { className: 'ogpsr-rf__intro' }, withBreaks( form.intro ) ) : null,
					// The form cannot be filled in here: it is only shown.
					el( components.Disabled, null, el( element.RawHTML, null, form.html ) )
				);
			}

			return el( element.Fragment, null,
				el( blockEditor.InspectorControls, null,
					el( components.PanelBody, { title: __( 'Form', 'semiauto-invoicing' ) },
						forms && forms.length > 1 ? el( components.SelectControl, {
							label: __( 'Form', 'semiauto-invoicing' ),
							value: form.id,
							options: forms.map( function ( item ) {
								return { value: item.id, label: item.name };
							} ),
							onChange: function ( value ) {
								props.setAttributes( { form: value } );
							}
						} ) : null,
						el( components.ToggleControl, {
							label: __( 'Show the title', 'semiauto-invoicing' ),
							checked: attributes.showTitle,
							onChange: function ( value ) {
								props.setAttributes( { showTitle: value } );
							}
						} ),
						el( components.ToggleControl, {
							label: __( 'Show the introduction', 'semiauto-invoicing' ),
							checked: attributes.showIntro,
							onChange: function ( value ) {
								props.setAttributes( { showIntro: value } );
							}
						} ),
						el( 'p', null, __( 'Fields and texts: SemiAuto Invoicing > Quotes > Request form.', 'semiauto-invoicing' ) )
					)
				),
				el( 'div', blockEditor.useBlockProps(), preview )
			);
		},
		save: function () {
			return null; // Printed by PHP.
		}
	} );
}( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n, window.wp.apiFetch ) );
