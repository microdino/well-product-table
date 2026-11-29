import { useEffect } from 'react';

export default function useSaveShortcut( onSave, enabled, saving ) {
	useEffect( () => {
		if ( ! enabled ) {
			return;
		}

		const handleSaveShortcut = ( event ) => {
			if (
				event.defaultPrevented ||
				! ( event.ctrlKey || event.metaKey ) ||
				event.altKey ||
				event.shiftKey ||
				event.key.toLowerCase() !== 's'
			) {
				return;
			}

			event.preventDefault();
			if ( ! event.repeat && ! saving ) {
				onSave();
			}
		};

		window.addEventListener( 'keydown', handleSaveShortcut );
		return () =>
			window.removeEventListener( 'keydown', handleSaveShortcut );
	} );
}
