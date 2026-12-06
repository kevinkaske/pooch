<!DOCTYPE html>
<html>
<head>
	<title>Welcome to Pooch</title>
	<?php echo csrfMetaTag(); ?>

	<!-- App JS -->
	<?php echo jsTags(); ?>
		
	<!-- App CSS -->
	<?php echo cssTags();?>
</head>
<body>
	<?php echo renderView(); ?>
</body>
</html>
