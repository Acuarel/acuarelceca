CECA_ADMIN = {
	_debugmode : false,

	run : function(){

		this.initConsole( );

		this.defineEventListeners(); // Setea listeners varios

		debug('Run finished');


	},


    initConsole : function(){
        if (typeof "debug" == 'function')return;
        if ( this._debugmode )
            window.debug = console.log.bind(window.console);
        else
            window.debug = function(){}
    },

    defineEventListeners : function(){

		$('#acuarelceca-info .panel-heading').on('click', function(e){
			$('#acuarelceca-info div.toggle').slideToggle();
			$('#acuarelceca-info .panel-heading span').toggleClass('oculta');

		});

		// Copiar URL IPN al portapapeles
		$('#acuarelceca-info').on('click', '.acuarelceca-copy-url', function(e){
			e.preventDefault();
			var $btn = $(this);
			var url = $.trim($('#acuarelceca-url-ipn').text());
			var labelOrig = $btn.html();
			var titleOk = $btn.attr('data-copied') || 'OK';

			var done = function(){
				$btn.addClass('acuarelceca-copied');
				$btn.html('<i class="icon-ok"></i> ' + titleOk);
				window.setTimeout(function(){
					$btn.removeClass('acuarelceca-copied');
					$btn.html(labelOrig);
				}, 1500);
			};

			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(url).then(done).catch(function(){
					CECA_ADMIN._copyFallback(url, done);
				});
			} else {
				CECA_ADMIN._copyFallback(url, done);
			}
		});

		$('.enviaredsys').on('click', function(e){
			e.preventDefault();

			if(CECA_ADMIN.validaForm()){
				$('#isacuarelsubmit').val(1);
				// GoGoGoGoGoGoGoGo!
				$( "#module_form" )[0].submit();
			}else{
				alert(acuarelredsys_translate.errors_on_form);
				//alert('epa');
			}
		});

    },

	/*
		Prevalidation before submit
	*/
	validaForm :function(){
		var correcto = false,
		valor = null;

		if( !$('#merchant_name').val()) {
			CECA_ADMIN._resaltaCampoBind('#merchant_name');

		}else if( !$('#merchant_code').val()) {
			CECA_ADMIN._resaltaCampoBind('#merchant_code');

		}else if( !$('#terminal_id').val()) {
			CECA_ADMIN._resaltaCampoBind('#terminal_id');

		}else if( $('#real_mode_off').is(':checked') &&  !$('#key_sim').val()) {
			CECA_ADMIN._resaltaCampoBind('#key_sim');

		}else if( $('#real_mode_on').is(':checked') &&  !$('#key_prod').val()) {
			CECA_ADMIN._resaltaCampoBind('#key_prod');


		}else correcto = true;

		debug('correcto: ' + correcto);
		return correcto;
	},


	_resaltaCampo : function ( params ){
		var campo;
		if ( typeof params.campo == "object" )campo = params.campo;
		else campo = $( params );
		campo.addClass( "errorBg" );
	},

	_resaltaCampoBind : function ( params ){
		var campo;
		if ( typeof params.campo == "object" )campo = params.campo;
		else campo = $( params );
		campo.addClass( "errorBg" );
		campo.bind( 'click focus' , function( ) {
	  		$( this ).removeClass( 'errorBg' );
		} );
	},

	_copyFallback : function(url, done){
		var $tmp = $('<input type="text">').css({position: 'fixed', left: '-9999px'}).val(url);
		$('body').append($tmp);
		$tmp[0].select();
		try {
			document.execCommand('copy');
			if (typeof done === 'function') {
				done();
			}
		} catch (err) {}
		$tmp.remove();
	},
}

// Evento onload
jQuery( document ).ready( function( $ ) {

	CECA_ADMIN.run();

});