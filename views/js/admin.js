CECA_ADMIN = {
	_debugmode : false,

	run : function(){
		this.initConsole();
		this.relabelRealModeSwitch();
		this.defineEventListeners();
		debug('Run finished');
	},

	/**
	 * form.tpl pinta Yes/No fijos; aquí se muestran Real / Pruebas.
	 */
	relabelRealModeSwitch : function(){
		if (typeof acuarelceca_mode_real === 'undefined' || typeof acuarelceca_mode_test === 'undefined') {
			return;
		}
		var $on = $('label[for="real_mode_on"]');
		var $off = $('label[for="real_mode_off"]');
		if (!$on.length || !$off.length) {
			return;
		}
		$on.text(acuarelceca_mode_real);
		$off.text(acuarelceca_mode_test);
	},

	initConsole : function(){
		if (typeof debug === 'function') {
			return;
		}
		if (this._debugmode) {
			window.debug = console.log.bind(window.console);
		} else {
			window.debug = function(){};
		}
	},

	defineEventListeners : function(){
		$('#acuarelceca-info .panel-heading').on('click', function(){
			$('#acuarelceca-info div.toggle').slideToggle();
			$('#acuarelceca-info .panel-heading span').toggleClass('oculta');
		});

		$('#acuarelceca-info').on('click', '.acuarelceca-copy-url', function(e){
			e.preventDefault();
			var $btn = $(this);
			var $code = $btn.siblings('code').first();
			if (!$code.length) {
				$code = $btn.closest('li').find('code').first();
			}
			var url = $.trim($code.text());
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

		CECA_ADMIN.bindAjaxConfigForms();
	},

	/**
	 * Cada bloque HelperForm en PS 1.6 no respeta id_form del módulo;
	 * enlazamos por el name del botón Guardar (submitAcuarelceca*).
	 */
	bindAjaxConfigForms : function(){
		var sectionByButton = {
			submitAcuarelcecaTpv: 'tpv',
			submitAcuarelcecaMethods: 'methods',
			submitAcuarelcecaExtra: 'extra'
		};

		$('form.defaultForm').each(function(){
			var $form = $(this);
			var section = null;

			$.each(sectionByButton, function(btnName, sec){
				if ($form.find('[name="' + btnName + '"]').length) {
					section = sec;
					return false;
				}
			});

			if (!section) {
				return;
			}

			$form.off('submit.acuarelceca').on('submit.acuarelceca', function(e){
				e.preventDefault();
				e.stopImmediatePropagation();
				CECA_ADMIN.submitConfigForm($form, section);
				return false;
			});

			$form.find('[name^="submitAcuarelceca"]').off('click.acuarelceca').on('click.acuarelceca', function(e){
				e.preventDefault();
				e.stopImmediatePropagation();
				$form.trigger('submit.acuarelceca');
				return false;
			});
		});
	},

	submitConfigForm : function($form, section){
		var $btn = $form.find('[name^="submitAcuarelceca"]').first();
		if (!$btn.length) {
			$btn = $form.find('button[type="submit"], input[type="submit"]').first();
		}

		var btnHtml = $btn.is('button') ? $btn.html() : $btn.val();
		var data = $form.serializeArray();

		data.push({name: 'acuarelceca_ajax', value: '1'});
		data.push({name: 'acuarelceca_section', value: section});

		if ($btn.prop('disabled')) {
			return;
		}

		$btn.prop('disabled', true);
		if ($btn.is('button')) {
			$btn.html('<i class="icon-refresh icon-spin"></i>');
		}

		$.ajax({
			url: window.location.href,
			type: 'POST',
			dataType: 'json',
			data: $.param(data),
			success: function(resp){
				if (resp && resp.success) {
					if (typeof showSuccessMessage === 'function') {
						showSuccessMessage(resp.message);
					} else {
						alert(resp.message);
					}
				} else {
					var msg = (resp && resp.message)
						? resp.message
						: (typeof acuarelceca_admin_msg_error !== 'undefined'
							? acuarelceca_admin_msg_error
							: 'Error');
					if (typeof showErrorMessage === 'function') {
						showErrorMessage(msg);
					} else {
						alert(msg);
					}
				}
			},
			error: function(){
				var msg = (typeof acuarelceca_admin_msg_error !== 'undefined')
					? acuarelceca_admin_msg_error
					: 'Error';
				if (typeof showErrorMessage === 'function') {
					showErrorMessage(msg);
				} else {
					alert(msg);
				}
			},
			complete: function(){
				$btn.prop('disabled', false);
				if ($btn.is('button')) {
					$btn.html(btnHtml);
				} else {
					$btn.val(btnHtml);
				}
			}
		});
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
	}
};

jQuery(document).ready(function(){
	CECA_ADMIN.run();
});
