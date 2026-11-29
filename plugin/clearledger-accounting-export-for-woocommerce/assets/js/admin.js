(function () {
	'use strict';

	function formatDate(date) {
		var year = date.getFullYear();
		var month = String(date.getMonth() + 1).padStart(2, '0');
		var day = String(date.getDate()).padStart(2, '0');
		return year + '-' + month + '-' + day;
	}

	function computePresetRange(preset) {
		var now = new Date();
		var year = now.getFullYear();
		var month = now.getMonth();

		if (preset === 'this_month') {
			return [new Date(year, month, 1), now];
		}

		if (preset === 'last_month') {
			return [new Date(year, month - 1, 1), new Date(year, month, 0)];
		}

		if (preset === 'last_quarter') {
			var currentQuarter = Math.floor(month / 3);
			var prevQuarter = currentQuarter - 1;
			var qYear = year;
			if (prevQuarter < 0) {
				prevQuarter = 3;
				qYear = year - 1;
			}
			var startMonth = prevQuarter * 3;
			return [new Date(qYear, startMonth, 1), new Date(qYear, startMonth + 3, 0)];
		}

		if (preset === 'this_year') {
			return [new Date(year, 0, 1), now];
		}

		return null;
	}

	document.addEventListener('DOMContentLoaded', function () {
		var groups = document.querySelectorAll('.claew-preset-buttons');
		groups.forEach(function (group) {
			var fromInput = document.getElementById(group.getAttribute('data-target-from'));
			var toInput = document.getElementById(group.getAttribute('data-target-to'));
			if (!fromInput || !toInput) {
				return;
			}

			var buttons = group.querySelectorAll('.claew-preset-btn');
			buttons.forEach(function (btn) {
				btn.addEventListener('click', function () {
					var range = computePresetRange(btn.getAttribute('data-preset'));
					if (!range) {
						return;
					}
					fromInput.value = formatDate(range[0]);
					toInput.value = formatDate(range[1]);
				});
			});
		});
	});
})();
