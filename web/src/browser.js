// Reads the page's config before anything else on the page runs, and hands silvertrail.js its data.
const script = document.currentScript;
const block = document.getElementById('silvertrail-config');
let raw = null;
if (!block) {
	console.warn('Silvertrail: put <script type="application/json" id="silvertrail-config"> before silvertrail.js.');
} else {
	try {
		raw = JSON.parse(block.textContent);
	} catch (error) {
		console.error('Silvertrail: #silvertrail-config is not valid JSON.', error);
	}
}

if (raw && !window.silvertrailConfig) {
	const setup = silvertrailSetup(SILVERTRAIL_DATA);
	const result = setup.configure(raw, {
		lang: document.documentElement.lang,
		base: script && script.src ? new URL('.', script.src).href : '',
	});
	result.problems.forEach((problem) => console.warn('Silvertrail: ' + problem));
	window.silvertrailConfig = result.payload;

	const calls = setup.consentMode(result, document.cookie, navigator.globalPrivacyControl === true);
	if (calls.length > 0) {
		window.dataLayer = window.dataLayer || [];
		window.gtag =
			window.gtag ||
			function gtag() {
				window.dataLayer.push(arguments);
			};
		calls.forEach((call) => window.gtag(...call));
	}

	const tags = result.tags.map((tag) => {
		const node = document.createElement('script');
		node.id = tag.id;
		if (tag.service) {
			node.type = 'text/plain';
			node.dataset.silvertrail = tag.service;
		}
		if (tag.src) {
			node.src = tag.src;
		} else {
			node.textContent = tag.code;
		}
		return node;
	});
	if (script && script.parentNode) {
		script.after(...tags);
	} else {
		document.head.append(...tags);
	}
}
