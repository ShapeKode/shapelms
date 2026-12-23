/**
 * Admin app entry.
 */
import { createRoot } from '@wordpress/element';
import { readConfig } from '../shared/config';
import App from './App';
import Select from '../shared/Select';
import './style.scss';

// Shared UI for add-ons (for example the styled dropdown that replaces SelectControl).
window.shapelmsUI = { ...( window.shapelmsUI || {} ), Select };

const root = document.getElementById( 'shapelms-admin' );

if ( root ) {
	const cfg = readConfig( root );
	createRoot( root ).render( <App screen={ root.getAttribute( 'data-screen' ) || 'dashboard' } config={ cfg } /> );
}
