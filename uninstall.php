<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) { exit; }
delete_option( 'cima_conv_opts' ); // Los convenios (contenido) no se borran al desinstalar.
