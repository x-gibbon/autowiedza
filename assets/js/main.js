function getSiteUrl()   { return window.SITE_URL   || ''; }
function getCsrfToken() { return window.CSRF_TOKEN || ''; }
function isLoggedIn()   { return !!window.IS_LOGGED_IN; }

$(function () {
	setupNavbar();
	setupFlashDismiss();
	setupImagePreview();
	setupTabs();
	setupClientValidation();
	setupCarSearch();
});

// Navbar
function setupNavbar() {
	var $burger = $('#navBurger');
	var $menu   = $('#navMenu');
	var $navbar = $('#navbar');

	$burger.on('click', function () {
		var open = $menu.hasClass('open');
		$menu.toggleClass('open', !open);
		$burger.toggleClass('open', !open);
		$burger.attr('aria-expanded', String(!open));
	});

	$menu.find('a').on('click', function () {
		$menu.removeClass('open');
		$burger.removeClass('open').attr('aria-expanded', 'false');
	});

	$(window).on('scroll', function () {
		$navbar.toggleClass('scrolled', $(this).scrollTop() > 20);
	});

	$(document).on('click', function (e) {
		if (!$(e.target).closest('.navbar').length) {
			$menu.removeClass('open');
			$burger.removeClass('open').attr('aria-expanded', 'false');
		}
	});
}

// Flash auto-dismiss
function setupFlashDismiss() {
	$('.flash').each(function () {
		var $el = $(this);
		setTimeout(function () {
			$el.fadeOut(400, function () { $(this).remove(); });
		}, 5000);
	});
}

// Image preview przed uploadem
function setupImagePreview() {
	$(document).on('change', 'input[type="file"][data-preview]', function () {
		var targetId = $(this).data('preview');
		var $preview = $('#' + targetId);
		var file     = this.files[0];

		if (!file) { $preview.hide(); return; }

		if (!['image/jpeg','image/png','image/webp'].includes(file.type)) {
			showToast('Dozwolone formaty: JPEG, PNG, WebP.', 'error');
			this.value = '';
			$preview.hide();
			return;
		}
		if (file.size > 5 * 1024 * 1024) {
			showToast('Plik przekracza limit 5 MB.', 'error');
			this.value = '';
			$preview.hide();
			return;
		}

		var reader = new FileReader();
		reader.onload = function (e) {
			$preview.find('img').attr('src', e.target.result);
			$preview.show();
		};
		reader.readAsDataURL(file);
	});
}

// Tabs
function setupTabs() {
	$(document).on('click', '.tab-btn', function () {
		var target     = $(this).data('tab');
		var $container = $(this).closest('.tabs-container');
		$container.find('.tab-btn').removeClass('active');
		$(this).addClass('active');
		$container.find('.tab-pane').removeClass('active');
		$('#' + target).addClass('active');
	});
}

// Walidacja kliencka
function setupClientValidation() {
	$(document).on('submit', 'form[data-validate]', function (e) {
		var $form = $(this);
		var valid = true;

		$form.find('.form-error').text('');
		$form.find('.is-invalid').removeClass('is-invalid');

		$form.find('[required]').each(function () {
			if (!$(this).val().trim()) {
				markInvalid($(this), 'To pole jest wymagane.');
				valid = false;
			}
		});

		$form.find('input[type="email"]').each(function () {
			var val = $(this).val().trim();
			if (val && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
				markInvalid($(this), 'Podaj prawidłowy adres e-mail.');
				valid = false;
			}
		});

		var validateType = $form.data('validate');
		var $pass = $form.find('input[name="password"]');
		if ($pass.length && (validateType === 'register' || validateType === 'change_password')) {
			var pw = $pass.val();
			if (pw.length < 8) {
				markInvalid($pass, 'Hasło musi mieć minimum 8 znaków.');
				valid = false;
			} else if (!/(?=.*[A-Z])(?=.*[0-9])/.test(pw)) {
				markInvalid($pass, 'Hasło musi zawierać wielką literę i cyfrę.');
				valid = false;
			}
		}

		var $pass2 = $form.find('input[name="password_confirm"]');
		if ($pass2.length && $pass.length && $pass.val() !== $pass2.val()) {
			markInvalid($pass2, 'Hasła nie są zgodne.');
			valid = false;
		}

		if (!valid) e.preventDefault();
	});
}

function markInvalid($el, msg) {
	$el.addClass('is-invalid');
	$el.closest('.form-group').find('.form-error').text(msg);
}

// Live search samochodów
function setupCarSearch() {
	var $input   = $('#heroSearch');
	var $results = $('#searchResults');

	if (!$input.length) return;

	var timer = null;

	$input.on('input', function () {
		var q = $(this).val().trim();
		clearTimeout(timer);

		if (q.length < 2) { $results.addClass('hidden').empty(); return; }

		timer = setTimeout(function () {
			$.ajax({
				url:      getSiteUrl() + '/ajax/search.php',
				method:   'GET',
				data:     { q: q },
				dataType: 'json'
			}).done(function (res) {
				$results.empty();
				if (!res.cars || res.cars.length === 0) {
					$results.append('<div class="search-no-results">Brak wyników dla „' + escHtml(q) + '"</div>');
				} else {
					res.cars.forEach(function (c) {
						var thumb = c.image_url
							? '<img src="' + escHtml(c.image_url) + '" alt="" class="search-thumb">'
							: '<div class="search-thumb search-thumb-ph">🚗</div>';
						var title = escHtml(c.make + ' ' + c.model) +
							(c.variant ? ' <span style="opacity:.7">' + escHtml(c.variant) + '</span>' : '');
						$results.append(
							'<a href="' + getSiteUrl() + '/pages/car.php?id=' + parseInt(c.id) + '" class="search-result-item">' +
								thumb +
								'<div class="search-result-info">' +
									'<div class="search-result-title">' + title + '</div>' +
									'<div class="search-result-meta">' + escHtml(String(c.year_from)) + ' · ' + escHtml(c.type_name) + '</div>' +
								'</div>' +
							'</a>'
						);
					});
				}
				$results.removeClass('hidden');
			});
		}, 280);
	});

	$(document).on('click', function (e) {
		if (!$(e.target).closest('.search-wrap').length) {
			$results.addClass('hidden');
		}
	});
}

// Toast
function showToast(message, type, duration) {
	type     = type     || 'info';
	duration = duration || 3500;

	var $container = $('#toast-container');
	if (!$container.length) $container = $('<div id="toast-container"></div>').appendTo('body');

	var $toast = $('<div class="toast toast-' + type + '">' + escHtml(message) + '</div>');
	$container.append($toast);
	setTimeout(function () { $toast.addClass('show'); }, 10);
	setTimeout(function () {
		$toast.removeClass('show');
		setTimeout(function () { $toast.remove(); }, 320);
	}, duration);
}
window.showToast = showToast;


function escHtml(str) {
	return String(str)
		.replace(/&/g, '&amp;').replace(/</g, '&lt;')
		.replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
}

// Search dropdown styles
$(function () {
    if ($('#search-dropdown-styles').length) return;

    const styles = `
        <style id="search-dropdown-styles">
            .search-wrap {
                position: relative;
                z-index: 60;
            }
            #searchResults {
                position: absolute;
                top: calc(100% + 6px);
                left: 0;
                width: 100%;
                max-width: 600px;
                background: var(--bg-card);
                border: 1px solid var(--border);
                border-radius: var(--radius);
                box-shadow: 0 8px 32px rgba(0,0,0,.7);
                max-height: 400px;
                overflow-y: auto;
                z-index: 200;
            }
            .search-result-item {
                display: flex;
                align-items: center;
                gap: 12px;
                padding: 10px 14px;
                border-bottom: 1px solid var(--border);
                color: var(--text);
                transition: background var(--transition);
            }
            .search-result-item:last-child {
                border-bottom: none;
            }
            .search-result-item:hover {
                background: var(--bg-3);
                color: var(--text);
            }
            .search-thumb {
                width: 52px;
                height: 36px;
                object-fit: cover;
                border-radius: 4px;
                flex-shrink: 0;
            }
            .search-thumb-ph {
                background: var(--bg-3);
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 1.2rem;
            }
            .search-result-title {
                font-weight: 600;
                font-size: .9rem;
            }
            .search-result-meta {
                color: var(--text-muted);
                font-size: .78rem;
            }
            .search-no-results {
                padding: 16px;
                text-align: center;
                color: var(--text-dim);
                font-size: .9rem;
            }
        </style>
    `;
    $(styles).appendTo('head');
});