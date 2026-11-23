panel.plugin( 'mawiswiss/silvertrail', {
	fields: {
		'silvertrail-toggles': { extends: 'k-toggles-field' },
		'silvertrail-toggle': { extends: 'k-toggle-field' },
		'silvertrail-number': { extends: 'k-number-field' },
		'silvertrail-text': { extends: 'k-text-field' },
		'silvertrail-revision': {
			props: {
				label: String,
				help: String,
				revision: Number,
				disabled: Boolean,
			},
			template: `
				<k-field :label="label" :help="help" :disabled="disabled" class="k-silvertrail-revision-field">
					<k-button-group>
						<k-button variant="filled" size="sm" icon="shield" :text="String(revision)" :disabled="true" />
						<k-button variant="filled" size="sm" icon="refresh" text="Ask everyone again" dialog="silvertrail/ask-again" :disabled="disabled" />
					</k-button-group>
				</k-field>
			`,
		},
	},
} );
