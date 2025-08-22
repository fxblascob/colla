<?php include_once("./include/cabecera.php"); ?>			
	
		<p>Colla 369</p>
		<div class="enlaces-centro">
            <?php
            echo "hola:<br>";
			echo Util::carga_novedades("./documentos/tracks.php"); 
			
			?>
		</div>
		
<?php include "./include/pie.php"; ?>	