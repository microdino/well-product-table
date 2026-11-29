/* Table selection and automatic filter submission, scoped to each shortcode. */
( function () {
	'use strict';
	const searchFocusKey = 'prta-search-focus';

	function restoreSearchFocus() {
		let pending;
		try {
			pending = JSON.parse(
				window.sessionStorage.getItem( searchFocusKey )
			);
			window.sessionStorage.removeItem( searchFocusKey );
		} catch {
			return;
		}

		if ( ! pending || pending.path !== window.location.pathname ) return;
		const search = document.getElementById( pending.id );
		const params = new URLSearchParams( window.location.search );
		if (
			! search?.matches( '.prta-search input[type="search"]' ) ||
			params.get( search.name ) !== pending.value ||
			document.activeElement !== document.body
		) {
			return;
		}

		// The server trims the query, so restore the text as the shopper typed it.
		search.value = pending.value;
		search.focus();
		search.setSelectionRange( pending.start, pending.end );
	}

	function initInfiniteScroll( wrapper, tbody, onRowsAdded ) {
		const loader = wrapper.querySelector( '.prta-infinite-scroll' );
		if ( ! loader || ! tbody ) return;

		const link = loader.querySelector( '.prta-load-more' );
		const errorMessage = loader.querySelector( '.prta-infinite-error' );
		const indicators = loader.querySelectorAll(
			'.prta-infinite-status span'
		);
		const observer =
			typeof IntersectionObserver === 'undefined'
				? null
				: new IntersectionObserver( ( entries ) => {
						if (
							entries.some( ( entry ) => entry.isIntersecting )
						) {
							loadNextPage();
						}
					} );
		let loading = false;

		async function loadNextPage( keyboard = false ) {
			if ( loading ) return;
			const restoreFocus = keyboard || document.activeElement === link;
			loading = true;
			observer?.disconnect();
			link.hidden = true;
			if ( errorMessage ) errorMessage.hidden = true;
			indicators.forEach( ( indicator ) => {
				indicator.hidden = false;
			} );
			try {
				const response = await fetch( link.href, {
					mode: 'same-origin',
				} );
				if ( ! response.ok )
					throw new Error( 'Could not load products' );
				const page = new DOMParser().parseFromString(
					await response.text(),
					'text/html'
				);
				const nextTable = Array.from(
					page.querySelectorAll( '.prta-wrapper' )
				).find(
					( table ) =>
						table.dataset.prtaSource === wrapper.dataset.prtaSource
				);
				const nextBody = nextTable?.querySelector(
					'.prta-table > tbody'
				);
				if ( ! nextBody ) throw new Error( 'Product table missing' );

				const rows = nextBody.querySelectorAll(
					':scope > tr[data-price]'
				);
				const nextLink = nextTable.querySelector( '.prta-load-more' );
				const nextUrl =
					nextLink &&
					new URL( nextLink.getAttribute( 'href' ), response.url );
				if ( nextUrl && nextUrl.href === link.href ) {
					throw new Error( 'Next page did not advance' );
				}
				tbody.append( ...rows );
				onRowsAdded( rows );
				if (
					restoreFocus &&
					rows.length &&
					document.activeElement === document.body
				) {
					rows[ 0 ].tabIndex = -1;
					rows[ 0 ].focus();
				}

				if ( nextUrl && rows.length ) {
					link.href = nextUrl.href;
					link.hidden = false;
					link.classList.toggle(
						'prta-load-more-auto',
						Boolean( observer )
					);
					observer?.observe( loader );
				} else {
					loader.hidden = true;
				}
			} catch {
				link.hidden = false;
				link.classList.remove( 'prta-load-more-auto' );
				if ( restoreFocus && document.activeElement === document.body )
					link.focus();
				if ( errorMessage ) errorMessage.hidden = false;
			} finally {
				indicators.forEach( ( indicator ) => {
					indicator.hidden = true;
				} );
				loading = false;
			}
		}

		link.addEventListener( 'click', ( event ) => {
			event.preventDefault();
			loadNextPage( event.detail === 0 );
		} );
		if ( observer ) {
			link.classList.add( 'prta-load-more-auto' );
			observer.observe( loader );
		}
	}

	function init() {
		document
			.querySelectorAll( '.prta-wrapper' )
			.forEach( function ( wrapper ) {
				function formatPrice( amount ) {
					const format = window.prtaPriceFormat;
					if ( ! format ) return String( amount );
					const decimals = Math.max(
						0,
						Number( format.decimals ) || 0
					);
					const parts = Number( amount )
						.toFixed( decimals )
						.split( '.' );
					const integer = parts[ 0 ].replace(
						/\B(?=(\d{3})+(?!\d))/g,
						format.thousandSeparator
					);
					const number =
						integer +
						( parts[ 1 ]
							? format.decimalSeparator + parts[ 1 ]
							: '' );
					const space = format.position.endsWith( '_space' )
						? '\u00a0'
						: '';
					return format.position.startsWith( 'right' )
						? number + space + format.symbol
						: format.symbol + space + number;
				}
				function updateRowTotal( row ) {
					const total = row.querySelector( '.prta-line-total' );
					if ( ! total ) return;
					const quantity = row.querySelector( '.prta-qty' );
					const count = Math.max(
						1,
						Math.floor( Number( quantity?.value ) || 1 )
					);
					total.textContent = formatPrice(
						( Number( total.dataset.price ) || 0 ) * count
					);
				}
				wrapper.addEventListener( 'input', function ( event ) {
					if ( event.target.matches( '.prta-qty' ) ) {
						const row = event.target.closest( 'tr' );
						updateRowTotal( row );
						if ( row.querySelector( '.prta-checkbox:checked' ) )
							update();
					}
				} );
				const search = wrapper.querySelector(
					'.prta-search input[type="search"]'
				);
				if ( search ) {
					let searchTimer;
					const rememberSearchFocus = () => {
						if ( document.activeElement !== search ) return;
						try {
							window.sessionStorage.setItem(
								searchFocusKey,
								JSON.stringify( {
									path: window.location.pathname,
									id: search.id,
									value: search.value,
									start: search.selectionStart,
									end: search.selectionEnd,
								} )
							);
						} catch {
							// Search can still submit when storage is unavailable.
						}
					};
					search.form.addEventListener( 'submit', function () {
						window.clearTimeout( searchTimer );
						rememberSearchFocus();
					} );
					search.addEventListener( 'input', function ( event ) {
						window.clearTimeout( searchTimer );
						if ( event.isComposing ) return;
						searchTimer = window.setTimeout( function () {
							if (
								typeof search.form.requestSubmit === 'function'
							) {
								search.form.requestSubmit();
							} else {
								rememberSearchFocus();
								search.form.submit();
							}
						}, 400 );
					} );
				}
				wrapper
					.querySelectorAll(
						'.prta-filters select, .prta-pagination select'
					)
					.forEach( function ( select ) {
						select.addEventListener( 'change', function () {
							const form = select.form;
							if ( ! form ) return;
							// Submit the entire form so category, tag and search stay combined.
							if ( typeof form.requestSubmit === 'function' )
								form.requestSubmit();
							else form.submit();
						} );
					} );
				const boxes = [];
				const toggles = wrapper.querySelectorAll( '.prta-select-all' );
				const bulkButtons =
					wrapper.querySelectorAll( '.prta-bulk-submit' );
				const variationSyncs = [];
				function initVariations( root ) {
					root.querySelectorAll( '.prta-variable-controls' ).forEach(
						function ( controls ) {
							const selects = Array.from(
								controls.querySelectorAll( '.prta-attribute' )
							);
							const variation =
								controls.querySelector( '.prta-variation' );
							let availableVariations;
							try {
								availableVariations = JSON.parse(
									controls.dataset.variations || '[]'
								);
							} catch {
								return;
							}
							if ( ! Array.isArray( availableVariations ) )
								return;
							const button =
								controls.querySelector( '.prta-cart' );
							function syncVariation() {
								const complete =
									selects.length > 0 &&
									selects.every( function ( select ) {
										return Boolean( select.value );
									} );
								const match =
									complete &&
									availableVariations.find(
										function ( item ) {
											return selects.every(
												function ( select ) {
													const value =
														item.attributes[
															select.dataset
																.attribute
														];
													return (
														value === '' ||
														value === select.value
													);
												}
											);
										}
									);
								variation.value = match
									? String( match.id )
									: '';
								const rowTotal = controls
									.closest( 'tr' )
									.querySelector( '.prta-line-total' );
								const row = controls.closest( 'tr' );
								if ( ! row.dataset.basePrice )
									row.dataset.basePrice = row.dataset.price;
								row.dataset.price = match
									? String( match.price )
									: row.dataset.basePrice;
								if ( rowTotal ) {
									if ( ! rowTotal.dataset.basePrice )
										rowTotal.dataset.basePrice =
											rowTotal.dataset.price;
									rowTotal.dataset.price = match
										? String( match.price )
										: rowTotal.dataset.basePrice;
								}
								const available = Boolean( match );
								button.disabled = ! available;
								const checkbox =
									controls.querySelector( '.prta-checkbox' );
								if ( checkbox ) {
									checkbox.disabled = ! available;
									if ( ! available ) checkbox.checked = false;
								}
							}
							selects.forEach( function ( select ) {
								select.addEventListener( 'change', function () {
									syncVariation();
									updateRowTotal( controls.closest( 'tr' ) );
									update();
								} );
							} );
							variationSyncs.push( syncVariation );
							syncVariation();
						}
					);
				}
				function update() {
					let available = 0;
					let count = 0;
					let items = 0;
					let total = 0;
					for ( const box of boxes ) {
						const row = box.closest( 'tr' );
						row.classList.toggle( 'prta-is-selected', box.checked );
						if ( box.disabled ) continue;
						available++;
						if ( box.checked ) {
							count++;
							const quantity = row.querySelector( '.prta-qty' );
							const amount = Math.max(
								1,
								Math.floor( Number( quantity?.value ) || 1 )
							);
							items += amount;
							total +=
								( Number( row.dataset.price ) || 0 ) * amount;
						}
					}
					toggles.forEach( function ( toggle ) {
						toggle.checked = available > 0 && count === available;
						toggle.indeterminate = count > 0 && count < available;
						toggle.disabled = available === 0;
					} );
					const formattedTotal = bulkButtons.length
						? formatPrice( total )
						: '';
					bulkButtons.forEach( function ( button ) {
						button.disabled = count === 0;
						const template =
							items === 1
								? button.dataset.singularTemplate
								: button.dataset.pluralTemplate;
						button.textContent = template
							.replace( /\{items\}/g, String( items ) )
							.replace( /\{total\}/g, formattedTotal );
					} );
				}
				toggles.forEach( function ( toggle ) {
					toggle.addEventListener( 'change', function () {
						for ( const box of boxes ) {
							if ( ! box.disabled ) box.checked = toggle.checked;
						}
						update();
					} );
				} );
				wrapper.addEventListener( 'change', function ( event ) {
					if ( event.target.matches( '.prta-checkbox' ) ) update();
				} );
				const scroll = wrapper.querySelector( '.prta-table-scroll' );
				function updateOverflow() {
					if ( ! scroll ) return;
					const overflows =
						scroll.scrollWidth > scroll.clientWidth + 1 ||
						scroll.scrollHeight > scroll.clientHeight + 1;
					scroll.tabIndex = overflows ? 0 : -1;
				}
				if ( typeof ResizeObserver !== 'undefined' && scroll ) {
					const observer = new ResizeObserver( updateOverflow );
					observer.observe( scroll );
					const table = scroll.querySelector( 'table' );
					if ( table ) observer.observe( table );
				}
				window.addEventListener( 'resize', updateOverflow );
				const tableBody = wrapper.querySelector(
					'.prta-table > tbody'
				);
				const initRows = ( rows ) => {
					for ( const row of rows ) {
						initVariations( row );
						updateRowTotal( row );
						boxes.push(
							...row.querySelectorAll( '.prta-checkbox' )
						);
					}
				};
				window.addEventListener( 'pageshow', () => {
					variationSyncs.forEach( ( sync ) => sync() );
					for ( const row of tableBody?.rows || [] )
						updateRowTotal( row );
					update();
				} );
				initRows( tableBody?.rows || [] );
				updateOverflow();
				update();
				initInfiniteScroll( wrapper, tableBody, ( rows ) => {
					initRows( rows );
					updateOverflow();
					update();
				} );
			} );
		restoreSearchFocus();
	}
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
