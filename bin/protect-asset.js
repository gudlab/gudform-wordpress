/**
 * Prefix generated block asset PHP with an ABSPATH guard.
 */
const fs = require( 'fs' );
const path = require( 'path' );

const file = path.join( __dirname, '..', 'build', 'index.asset.php' );
if ( ! fs.existsSync( file ) ) {
	process.exit( 0 );
}

let php = fs.readFileSync( file, 'utf8' );
if ( php.includes( 'ABSPATH' ) ) {
	process.exit( 0 );
}

php = php.replace(
	/^<\?php\s*/,
	"<?php\nif ( ! defined( 'ABSPATH' ) ) {\n\texit;\n}\n\n"
);
fs.writeFileSync( file, php );
