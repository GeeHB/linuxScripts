<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Strict//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-strict.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="fr" lang="fr">
	<head>
		<title>Portail WIFI de Saint Martin d'Hères</title>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
		<meta http-equiv="Content-Script-Type" content="text/javascript"/>
		<link rel="shortcut icon" type="images/x-icon" href="/pics/favicon.ico" />
		<link rel="stylesheet" href="/css/styles.css" type="text/css" media="screen" />
		<link rel="stylesheet" type="text/css" href="smhStyle.css" media="screen">
	</head>
	<body>
		<div id='firstboxlogin'>
			<div id='logo_login'></div>
			<div id='text-login'>Bienvenue sur le portail WIFI de la ville de Saint Martin d'Hères</div>
			<div id='boxlogin'>
				<form action="http://192.168.1.1:8002/index.php?zone=portailsmh" method='post'>
					<input name="redirurl" type="hidden" value="http://www.google.fr">
					<input name="zone" type="hidden" value="portailsmh">	
					<p class="login_input">
						<input type="text" name="auth_user" id="login_name" required="required"
								placeholder="Identifiant" />
						<span class="login_img"></span>
					</p>
					<p class="login_input">
						<input type="password" name="auth_pass" id="login_password" required="required"
								placeholder="Mot de passe"  />
						<span class="login_img"></span>
					</p>
					<p class="login_input">
						<input type="submit" name="submit" value="Envoyer" class="submit" />
					</p>
				</form>
			</div>
		</div>
	</body>
</html>