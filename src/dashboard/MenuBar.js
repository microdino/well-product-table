const { __ } = wp.i18n;
import { useEffect, useState } from 'react';
import Settings from './Settings';
import Dashboard from './Dashboard';
import Single from './Single';
import { Button } from '@wordpress/components';

const getRoute = () => {
	const match = window.location.hash.match( /^#\/table\/(new|\d+)$/ );
	if ( match ) {
		return {
			nav: 'single',
			tableId: match[ 1 ] === 'new' ? null : Number( match[ 1 ] ),
		};
	}
	return {
		nav: window.location.hash === '#/settings' ? 'settings' : 'dashboard',
		tableId: null,
	};
};

const MenuBar = () => {
	const initialRoute = getRoute();
	const [ currentNav, setCurrentNav ] = useState( initialRoute.nav );
	const [ tableId, setTableId ] = useState( initialRoute.tableId );
	const applyRoute = () => {
		const route = getRoute();
		setCurrentNav( route.nav );
		setTableId( route.tableId );
	};
	useEffect( () => {
		window.addEventListener( 'popstate', applyRoute );
		window.addEventListener( 'hashchange', applyRoute );
		return () => {
			window.removeEventListener( 'popstate', applyRoute );
			window.removeEventListener( 'hashchange', applyRoute );
		};
	}, [] );
	const setUrl = ( hash, replace = false ) => {
		const url = `${ window.location.pathname }${ window.location.search }${ hash }`;
		window.history[ replace ? 'replaceState' : 'pushState' ]( {}, '', url );
	};
	const editTable = ( id = null ) => {
		setTableId( id );
		setCurrentNav( 'single' );
		setUrl( `#/table/${ id || 'new' }` );
	};
	const navigate = ( nav ) => {
		setCurrentNav( nav );
		setTableId( null );
		setUrl( nav === 'settings' ? '#/settings' : '' );
	};
	const menuItems = [
		{ to: 'dashboard', label: __( 'Product Table', 'well-product-table' ) },
		{ to: 'settings', label: __( 'Settings', 'well-product-table' ) },
	];

	return (
		<>
			<nav
				className="prta-admin-menu"
				aria-label={ __( 'Well Product Table', 'well-product-table' ) }
			>
				<div className="prta-admin-menu-brand">
					<img
						width="55"
						src={ localize.url + 'assets/img/logo.svg' }
						alt={ __( 'Well Product Table', 'well-product-table' ) }
					/>
					<span>{ localize.version }</span>
				</div>
				<div className="prta-admin-menu-items">
					{ menuItems.map( ( item ) => (
						<Button
							key={ item.to }
							variant="tertiary"
							isPressed={ currentNav === item.to }
							onClick={ () => navigate( item.to ) }
						>
							{ item.label }
						</Button>
					) ) }
				</div>
				<div className="prta-admin-menu-resources">
					<Button
						icon="book"
						variant="tertiary"
						href="https://www.producttables.com/docs/"
						target="_blank"
						rel="noopener noreferrer"
					>
						{ __( 'Documentation', 'well-product-table' ) }
					</Button>
					<Button
						icon="sos"
						variant="tertiary"
						href="https://www.producttables.com/support/"
						target="_blank"
						rel="noopener noreferrer"
					>
						{ __( 'Get Support', 'well-product-table' ) }
					</Button>
				</div>
			</nav>
			{ currentNav === 'settings' && <Settings /> }
			{ currentNav === 'dashboard' && <Dashboard onEdit={ editTable } /> }
			{ currentNav === 'single' && (
				<Single
					tableId={ tableId }
					onTableIdResolved={ ( id ) =>
						setUrl( `#/table/${ id }`, true )
					}
				/>
			) }
		</>
	);
};
export default MenuBar;
