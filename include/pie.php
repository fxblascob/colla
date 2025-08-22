                        <address>
                            Para más información, escribe un correo a esta dirección <span style="color:blue;">erasmusplus@iessanvicente.com</span>
                        </address>
                    </div>
                    <div class="col-xs-12 col-sm-6 col-md-3">
                        <div class="row">
                                <div class="col imagenes" id="slideShowImages" >
                                        <?php Util::carga_todas_imagenes("./documentos/imagenes_fondo_web");	?>
                                </div> 
                        </div> 
                        <div class="row">
                            <div class="col">
                                <?php $novedades = Util::carga_novedades("./documentos/novedades_fondo_web/novedades"); ?>
                                <div id="novedades" >
                                    <p id='novedades-message' >Novedades</p>
                                    <?php echo $novedades; ?>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col">
                                <?php $novedades = Util::carga_novedades("./documentos/novedades_fondo_web/historico"); ?>
                                <div id="historico">
                                    <p id='historico-message' >Histórico</p>
                                    <?php echo $novedades; ?>
                                </div>
                            </div>
                        </div>
                    </div>	
                </div>
            </main>
            <footer>
                <div id="redes_sociales">
                  
                </div>
                <p> colla 359 </p> 
            </footer>
        </div>
    </body>
</html>