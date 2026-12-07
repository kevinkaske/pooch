<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Welcome to Pooch</title>
	<?php echo csrfMetaTag(); ?>

	<!-- App JS -->
	<?php echo jsTags(); ?>
		
	<!-- App CSS -->
	<?php echo cssTags();?>
</head>
<body>
	<?php echo flashMessages(); ?>
	<?php echo renderView(); ?>
</body>
</html>
