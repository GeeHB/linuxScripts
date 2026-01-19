<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.1//EN" "http://www.w3.org/TR/xhtml11/DTD/xhtml11.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
	<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />

	<title>Nested Layouts</title>

	<link type="text/css" rel="stylesheet" href="/ldap2dir/jquerylayout/layout-default-latest.css" />

	<style type="text/css">
	/*
	 *	NOTE: All CSS is purely cosmetic - it does not affect functionality
	 */

	/* customize borders to avoid double-borders around inner-layouts */
	.ui-layout-pane {
		border:			0; /* override layout-default-latest.css */
		border-top:		1px solid #BBB;
		border-bottom:	1px solid #BBB;
	}
	.ui-layout-pane-north ,
	.ui-layout-pane-south {
		border:			1px solid #BBB;
		overflow:		hidden;
	}
	.ui-layout-pane-west ,
	.ui-layout-pane-east {
	}
	.ui-layout-pane-center	{
		border-left:	0;
		border-right:	0;
		}
		.ldapAgentAttr {
			border:		1px solid #BBB;
		}

	/* add shading to outer sidebar-panes */
	.outer-west ,
	.outer-east {
		background-color: #EEE;
	}
	.ldapOrgList ,
	.middle-east {
		background-color: #F8F8F8;
	}

	/* remove padding & scrolling from panes that are 'containers' for nested layouts */
	.ldapRulerBk ,
	.ldapOUContent {
		border:			0; /* cosmetic */
		padding:		0;
		overflow:		hidden;
	}

	/*
	 *	customize borders on panes/resizers to make pretty
	 */
	.ui-layout-pane-west		{ border-right:		0; }
	.ui-layout-resizer-west		{ border-left:		1px solid #BBB; }
	.ui-layout-pane-east		{ border-left:		0; }
	.ui-layout-resizer-east		{ border-right:		1px solid #BBB; }
	.ui-layout-pane-north		{ border-bottom:	0; }
	.ui-layout-resizer-north	{ border-top:		1px solid #BBB; }
	.ui-layout-pane-south		{ border-top:		0; }
	.ui-layout-resizer-south	{ border-bottom: 	1px solid #BBB; }
	/*
	 *	add borders to resizers when pane is 'closed'
	 *
	 *.ui-layout-resizer-closed	{ border:			1px solid #BBB; }
	 */
	/*
	 *	show both borders when the resizer is 'dragging'
	 */
	.ui-layout-resizer-west-dragging ,
	.ui-layout-resizer-east-dragging {
		border-left:		1px solid #BBB;
		border-right:		1px solid #BBB;
	}
	.ui-layout-resizer-north-dragging ,
	.ui-layout-resizer-south-dragging {
		border-top:		1px solid #BBB;
		border-bottom:	1px solid #BBB;
	}

	</style>

	<script type="text/javascript" src="/ldap2dir/js/jquery/jquery-latest.js"></script>
	<script type="text/javascript" src="/ldap2dir/js/jquery/jquery-ui-latest.js"></script>
	<script type="text/javascript" src="/ldap2dir/js/jquery/jquery.layout-latest.js"></script>

	<script type="text/javascript">

	$(document).ready(function () {

		// OUTER-LAYOUT
		$('body').layout({
			center__paneSelector:	".ldapRulerBk"
		,	spacing_open:			8  // ALL panes
		,	spacing_closed:			12 // ALL panes

			// Intérieur
		,	center__childOptions: {
				center__paneSelector:	".ldapOUContent"
			,	west__paneSelector:		".ldapOrgList"
			,	west__size:				450
			,	spacing_open:			8  // ALL panes
			,	spacing_closed:			12 // ALL panes

				// Partie droite
			,	center__childOptions: {
					center__paneSelector:	".ldapAgentAttr"
				,	north__paneSelector:	".ldapAgentList"
				,	north__size:			300
				,	spacing_open:			8  // ALL panes
				,	spacing_closed:			8  // ALL panes
				,	west__spacing_closed:	12
				,	east__spacing_closed:	12
				}
			}
		});

	});
	</script>

</head>
<body>

<div class="ldapRulerBk">
	<div class="ldapOrgList">Arborescence LDAP</div>
	<div class="ldapOUContent">
		<div class="ldapAgentList">Liste des agents</div>
		<div class="ldapAgentAttr">Attributs</div>
	</div>
</div>

</body>
</html>
