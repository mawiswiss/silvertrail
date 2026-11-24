// The config of a page without a CMS, turned into the script's data as core does on a server.
// The data comes from core through scripts/build-web-data.php. Node loads this file too, for the check.
function silvertrailSetup(data) {
	const ID = /^[a-z0-9][a-z0-9_-]*$/;
	const PLACEHOLDER = /%(?:\d+\$)?s/g;
	const OWN_KEYS = ['services', 'groups', 'google', 'texts', 'privacy', 'locale', 'revision', 'path', 'record', '$schema'];
	const SETTINGS = data.settings.defaults;

	const isObject = (value) => value !== null && typeof value === 'object' && !Array.isArray(value);
	const strings = (value) => [].concat(value ?? []).filter((item) => typeof item === 'string' && item !== '');
	const phpString = (value) => (value === true ? '1' : value === false || value === null ? '' : String(value));
	const sprintf = (text, ...args) => {
		let next = 0;
		return text.replace(/%(?:(\d+)\$)?([sd%])/g, (match, position, type) =>
			type === '%' ? '%' : String(args[position ? Number(position) - 1 : next++]),
		);
	};

	function language(lang) {
		const code = String(lang || '').toLowerCase().slice(0, 2);
		return data.languages[code] ? code : 'en';
	}

	// FNV-1a, so the page and the check agree without waiting for crypto.subtle.
	function hash(ids) {
		let value = 0x811c9dc5;
		for (const char of [...ids].sort().join(',')) {
			value ^= char.charCodeAt(0);
			value = Math.imul(value, 0x01000193) >>> 0;
		}
		return value.toString(16).padStart(8, '0');
	}

	function normalize(key, value) {
		const fallback = SETTINGS[key];
		if (key === 'floating_button') {
			return value === true ? 'always' : data.settings.choices[key].includes(value) ? value : 'auto';
		}
		if (data.settings.choices[key]) {
			return data.settings.choices[key].includes(value) ? value : fallback;
		}
		if (data.settings.ranges[key]) {
			const [min, max] = data.settings.ranges[key];
			const number = typeof value === 'string' && value.trim() !== '' ? Number(value) : value;
			return typeof number === 'number' && Number.isFinite(number) ? Math.max(min, Math.min(max, Math.trunc(number))) : fallback;
		}
		if (key === 'webmcp_tokens') {
			return [...new Set([].concat(value ?? []).filter((token) => typeof token === 'string' && token.trim() !== '').map((token) => token.trim()))];
		}
		if (key === 'require_choice' && value === null) {
			return null;
		}
		return !(value === false || value === null || value === 0 || value === '' || value === '0' || (Array.isArray(value) && value.length === 0));
	}

	function settings(raw, problems) {
		const all = { ...SETTINGS };
		for (const key of Object.keys(SETTINGS)) {
			if (!(key in raw)) {
				continue;
			}
			const value = raw[key];
			const clean = normalize(key, value);
			const same =
				JSON.stringify(clean) === JSON.stringify(value) ||
				(!isObject(value) && !Array.isArray(value) && !Array.isArray(clean) && phpString(clean) === phpString(value));
			if (!same) {
				problems.push(`The config sets an invalid "${key}", so Silvertrail uses ${JSON.stringify(clean)}.`);
			}
			all[key] = clean;
		}
		all.require_choice ??= all.layout === 'modal';
		return all;
	}

	function unknown(values, type) {
		return Object.keys(values)
			.filter((key) => !data.keys[type].includes(key))
			.join(', ');
	}

	function normalizePattern(pattern) {
		return pattern.trim().toLowerCase().replace(/^(https?:)?\/\//, '').replace(/^www\./, '');
	}

	function services(raw, all, words, problems) {
		const groups = {};
		for (const [id, group] of Object.entries(data.groups)) {
			groups[id] = { ...group, ...words.groups[id] };
		}
		for (const [id, args] of Object.entries(isObject(raw.groups) ? raw.groups : {})) {
			groups[id] = { ...(groups[id] || {}), ...(isObject(args) ? args : {}) };
		}

		const months = all.expiry_months;
		const own = {
			group: 'essential',
			name: 'Silvertrail',
			provider: words.own.provider,
			purpose: words.own.purpose,
			privacy_url: typeof raw.privacy === 'string' ? raw.privacy : '',
			cookies: 'silvertrail',
			expiry: sprintf(words.months[months === 1 ? 0 : 1], months),
			hosts: [],
			handles: [],
			google: [],
			consent: 'required',
			tag_id: '',
		};
		const preset = (id) => {
			const found = data.presets[id];
			return found ? { ...found.service, purpose: words.purposes[id], handles: [], tag_id: '' } : null;
		};
		const merged = { silvertrail: own };
		for (const id of Object.keys(data.presets)) {
			if (data.presets[id].onByDefault) {
				merged[id] = preset(id);
			}
		}
		for (const [id, args] of Object.entries(isObject(raw.services) ? raw.services : {})) {
			if (args === false) {
				delete merged[id];
				continue;
			}
			merged[id] = { ...(merged[id] || preset(id) || {}), ...(isObject(args) ? args : {}) };
		}

		const google = isObject(raw.google) ? raw.google : {};
		const keys = unknown(google, 'google');
		if (keys !== '') {
			problems.push(`The google array has unknown keys: ${keys}.`);
		}
		const mode = google.mode ?? 'basic';
		if (!['basic', 'advanced'].includes(mode)) {
			problems.push('The Consent Mode must be basic or advanced, so Silvertrail uses basic.');
		}

		const cleanGroups = {};
		for (const [id, group] of Object.entries(groups)) {
			if (!ID.test(id) || !isObject(group)) {
				problems.push('Skipped a group with an invalid ID.');
				continue;
			}
			const keys = unknown(group, 'group');
			if (keys !== '') {
				problems.push(`The group "${id}" has unknown keys: ${keys}.`);
			}
			cleanGroups[id] = {
				name: String(group.name ?? id),
				description: String(group.description ?? ''),
				locked: id === 'essential' || !!group.locked,
				consent_api: data.consentApi.includes(group.consent_api) ? group.consent_api : 'marketing',
				in_place: !!group.in_place,
			};
		}

		const clean = {};
		for (const [id, service] of Object.entries(merged)) {
			if (!ID.test(id) || !isObject(service)) {
				problems.push('Skipped a service with an invalid ID.');
				continue;
			}
			const keys = unknown(service, 'service');
			if (keys !== '') {
				problems.push(`The service "${id}" has unknown keys: ${keys}.`);
			}
			const group = String(service.group ?? '');
			if (!cleanGroups[group]) {
				problems.push(`Skipped the service "${id}" because its group "${group}" does not exist.`);
				continue;
			}
			const tagId = String(service.tag_id ?? '');
			if (cleanGroups[group].in_place && (strings(service.handles).length > 0 || tagId !== '')) {
				problems.push(`The service "${id}" loads scripts, but its group "${group}" asks in place, so no banner asks for it. Move it to another group.`);
			}
			if (!['required', 'exempt'].includes(service.consent ?? 'required')) {
				problems.push(`The service "${id}" sets consent to neither required nor exempt, so it needs consent.`);
			}
			const pattern = data.presets[id]?.tagId?.pattern;
			if (pattern && !data.presets[id].onByDefault && !new RegExp(pattern).test(tagId)) {
				problems.push(`The service "${id}" has the tag ID "${tagId}", which does not look like ${data.presets[id].tagId.example}, so its tag is not printed.`);
			}
			const types = strings(service.google);
			const wrong = types.filter((type) => !data.googleTypes.includes(type));
			if (wrong.length > 0) {
				problems.push(`The service "${id}" names unknown Consent Mode types: ${wrong.join(', ')}.`);
			}
			clean[id] = {
				group,
				name: String(service.name ?? id),
				provider: String(service.provider ?? ''),
				purpose: String(service.purpose ?? ''),
				privacy_url: String(service.privacy_url ?? ''),
				cookies: String(service.cookies ?? ''),
				expiry: String(service.expiry ?? ''),
				hosts: strings(service.hosts).map(normalizePattern),
				handles: strings(service.handles),
				google: types.filter((type) => data.googleTypes.includes(type)),
				consent: service.consent === 'exempt' ? 'exempt' : 'required',
				tag_id: tagId,
			};
		}
		clean.silvertrail = own;
		return {
			groups: cleanGroups,
			services: clean,
			google: { mode: mode === 'advanced' ? 'advanced' : 'basic', url_passthrough: !!google.url_passthrough },
		};
	}

	function texts(raw, lang, words, problems) {
		const own = isObject(raw.texts) && isObject(raw.texts[lang]) ? raw.texts[lang] : {};
		const valid = {};
		for (const [key, text] of Object.entries(own)) {
			if (!(key in words.texts)) {
				problems.push(`The Silvertrail translation from the config: ${key} is not a Silvertrail text.`);
			} else if (typeof text !== 'string') {
				problems.push(`The Silvertrail translation from the config: ${key} must be a string.`);
			} else if (text.trim() !== '') {
				const expected = (data.languages.en.texts[key].match(PLACEHOLDER) || []).length;
				const rest = text.replace(/%%/g, '').replace(PLACEHOLDER, '');
				if (expected > 0 && ((text.match(PLACEHOLDER) || []).length !== expected || rest.includes('%'))) {
					problems.push(`The Silvertrail translation from the config: ${key} needs exactly one %s where the service name goes, and no other % sign.`);
				} else {
					valid[key] = text;
				}
			}
		}
		return { ...words.texts, ...valid };
	}

	// What core builds on a server: the settings, groups, services and texts, the script's data and the official tags.
	function configure(raw, { lang = '', base = '' } = {}) {
		raw = isObject(raw) ? raw : {};
		const problems = [];
		const extra = Object.keys(raw).filter((key) => !(key in SETTINGS) && !OWN_KEYS.includes(key));
		if (extra.length > 0) {
			problems.push(`The config has unknown keys: ${extra.join(', ')}.`);
		}
		const all = settings(raw, problems);
		const code = language(lang || raw.locale);
		const words = data.languages[code];
		const config = services(raw, all, words, problems);
		const text = texts(raw, code, words, problems);

		const ids = Object.keys(config.services);
		const essential = all.enabled ? ids.filter((id) => config.services[id].consent === 'exempt' || config.groups[config.services[id].group].locked) : ids;
		const consent = ids.filter((id) => !essential.includes(id));
		const ungated = (id) => config.google.mode === 'advanced' && config.services[id].google.length > 0;
		const google = {};
		const payloadServices = {};
		for (const id of ids) {
			const service = config.services[id];
			for (const type of service.google) {
				(google[type] ||= []).push(id);
			}
			payloadServices[id] = { name: service.name, group: service.group, hosts: service.hosts, google: service.google };
			if (service.tag_id !== '') {
				payloadServices[id].tagId = service.tag_id;
			}
			for (const key of ['provider', 'purpose']) {
				if (service[key] !== '') {
					payloadServices[id][key] = service[key];
				}
			}
		}

		const record = typeof raw.record === 'string' ? raw.record : '';
		const payload = {
			n: Math.max(1, Number.isInteger(raw.revision) ? raw.revision : 1),
			cookie: 'silvertrail',
			path: '/' + String(typeof raw.path === 'string' ? raw.path : '').replace(/^\/+|\/+$/g, ''),
			maxAge: Math.max(1, all.expiry_months) * 2592000,
			essential,
			ungated: ids.filter(ungated),
			services: payloadServices,
			needsBanner: consent.some((id) => !config.groups[config.services[id].group].in_place),
			google,
			consentApi: [],
			gpc: all.gpc,
			webmcp: all.webmcp && base ? base + 'webmcp.js' : '',
			layout: all.layout,
			require: all.require_choice,
			check: false,
			record,
			recordIds: all.records && record !== '',
			texts: { held: text.trail_held, unknown: text.trail_unknown, none: text.trail_none },
			hash: hash(consent),
		};

		const tags = [];
		for (const [id, service] of Object.entries(config.services)) {
			const pattern = data.presets[id]?.tagId?.pattern;
			if (!all.enabled || !pattern || !new RegExp(pattern).test(service.tag_id)) {
				continue;
			}
			data.presets[id].tags.forEach((tag, index) => {
				const fill = (value) =>
					value.split(JSON.stringify(data.tagId)).join(JSON.stringify(service.tag_id)).split(data.tagId).join(encodeURIComponent(service.tag_id));
				tags.push({
					id: `silvertrail-${id}-${index}`,
					service: ungated(id) ? '' : id,
					src: tag.src ? fill(tag.src) : '',
					code: tag.code ? fill(tag.code) : '',
				});
			});
		}

		return { settings: all, config, texts: text, language: code, payload, tags, problems };
	}

	// Google Consent Mode's default, and the stored choice, before any Google tag.
	function consentMode(result, cookie, gpc) {
		const { payload, config } = result;
		if (Object.keys(payload.google).length === 0) {
			return [];
		}
		const defaults = Object.fromEntries(data.googleTypes.map((type) => [type, 'denied']));
		defaults.security_storage = 'granted';
		defaults.wait_for_update = 500;
		const calls = [['consent', 'default', defaults], ['set', 'ads_data_redaction', true]];
		if (config.google.url_passthrough) {
			calls.push(['set', 'url_passthrough', true]);
		}
		const match = String(cookie || '').match(new RegExp('(?:^|; )' + payload.cookie + '=([^;]*)'));
		let stored = null;
		try {
			stored = match ? JSON.parse(decodeURIComponent(match[1])) : null;
		} catch {
			stored = null;
		}
		if (stored && Array.isArray(stored.c) && stored.n >= payload.n && stored.h === payload.hash && !(payload.gpc && gpc && !stored.g)) {
			const update = {};
			for (const [type, ids] of Object.entries(payload.google)) {
				update[type] = ids.some((id) => stored.c.includes(id) || payload.essential.includes(id)) ? 'granted' : 'denied';
			}
			calls.push(['consent', 'update', update]);
		}
		return calls;
	}

	return { configure, consentMode, hash, language, presets: data.presets };
}
