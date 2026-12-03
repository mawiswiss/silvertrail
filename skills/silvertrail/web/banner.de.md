Silvertrail's banner, rendered by core from `templates/banner.php` with every preset and one service of your own, HubSpot. Keep the services the page's config has, delete the others and any group left empty, and copy a service's `<li>` for one of your own. Point the privacy and imprint links at the site's own pages, and delete the imprint link on a site without one. Keep every `data-silvertrail-*` attribute.

```html
<dialog
	id="silvertrail-banner"
	class="silvertrail silvertrail--modal"
	aria-labelledby="silvertrail-title"
	data-silvertrail-banner
	data-silvertrail-appearance="light"
	popover
>
	<div class="silvertrail__inner">
		<h2 id="silvertrail-title" class="silvertrail__title" tabindex="-1" autofocus>Datenschutz-Einstellungen</h2>

		<div class="silvertrail__view" data-silvertrail-view="entrance">
			<p class="silvertrail__text">Wir verwenden Cookies und ähnliche Technologien. Einige braucht diese Website, damit sie funktioniert. Alles andere läuft nur, wenn Sie zustimmen.</p>
		</div>

		<div class="silvertrail__view" data-silvertrail-view="preferences" hidden>
			<p class="silvertrail__text">Wählen Sie, was auf dieser Website laufen darf. Sie können das jederzeit ändern.</p>
			<p class="silvertrail__note" data-silvertrail-gpc hidden>Ihr Browser sendet Global Privacy Control. Deshalb laufen nur notwendige Dienste, außer Sie erlauben hier mehr.</p>
			<ul class="silvertrail__groups">
									<li class="silvertrail__group">
						<label class="silvertrail__switch">
							<input
								type="checkbox"
								switch
								data-silvertrail-group="essential"
								checked disabled							>
							<span class="silvertrail__group-name">Notwendig</span>
						</label>
													<p class="silvertrail__group-text">Für den Betrieb der Website nötig. Sie sind immer aktiv.</p>
												<details class="silvertrail__details">
							<summary>
								1 Dienst							</summary>
							<ul class="silvertrail__services">
																	<li class="silvertrail__service">
										<label class="silvertrail__switch">
											<input
												type="checkbox"
												switch
												value="silvertrail"
												data-silvertrail-service
												data-group="essential"
												checked disabled											>
											<span class="silvertrail__service-name">Silvertrail</span>
										</label>
										<dl class="silvertrail__info">
																																				<dt>Anbieter</dt>
													<dd>Der Betreiber dieser Website</dd>
																																																<dt>Zweck</dt>
													<dd>Speichert Ihre Einwilligungen.</dd>
																																																<dt>Cookies</dt>
													<dd>silvertrail</dd>
																																																<dt>Speicherdauer</dt>
													<dd>6 Monate</dd>
																																														<dt>Datenschutzerklärung</dt>
												<dd><a href="/privacy.html" rel="noopener" target="_blank"></a></dd>
																					</dl>
									</li>
															</ul>
						</details>
					</li>
									<li class="silvertrail__group">
						<label class="silvertrail__switch">
							<input
								type="checkbox"
								switch
								data-silvertrail-group="statistics"
															>
							<span class="silvertrail__group-name">Statistik</span>
						</label>
													<p class="silvertrail__group-text">Zeigen uns, wie Besucher diese Website nutzen, damit wir sie verbessern können.</p>
												<details class="silvertrail__details">
							<summary>
								1 Dienst							</summary>
							<ul class="silvertrail__services">
																	<li class="silvertrail__service">
										<label class="silvertrail__switch">
											<input
												type="checkbox"
												switch
												value="google-analytics"
												data-silvertrail-service
												data-group="statistics"
																							>
											<span class="silvertrail__service-name">Google Analytics</span>
										</label>
										<dl class="silvertrail__info">
																																				<dt>Anbieter</dt>
													<dd>Google Ireland Limited, Gordon House, Barrow Street, Dublin 4, Ireland</dd>
																																																<dt>Zweck</dt>
													<dd>Misst, wie Besucher diese Website nutzen.</dd>
																																																																																												<dt>Datenschutzerklärung</dt>
												<dd><a href="https://business.safety.google/privacy/" rel="noopener" target="_blank">business.safety.google</a></dd>
																					</dl>
									</li>
															</ul>
						</details>
					</li>
									<li class="silvertrail__group">
						<label class="silvertrail__switch">
							<input
								type="checkbox"
								switch
								data-silvertrail-group="marketing"
															>
							<span class="silvertrail__group-name">Marketing</span>
						</label>
													<p class="silvertrail__group-text">Messen Werbung und zeigen Ihnen Werbung, die zu Ihren Interessen passt, auch auf anderen Websites.</p>
												<details class="silvertrail__details">
							<summary>
								5 Dienste							</summary>
							<ul class="silvertrail__services">
																	<li class="silvertrail__service">
										<label class="silvertrail__switch">
											<input
												type="checkbox"
												switch
												value="google-tag-manager"
												data-silvertrail-service
												data-group="marketing"
																							>
											<span class="silvertrail__service-name">Google Tag Manager</span>
										</label>
										<dl class="silvertrail__info">
																																				<dt>Anbieter</dt>
													<dd>Google Ireland Limited, Gordon House, Barrow Street, Dublin 4, Ireland</dd>
																																																<dt>Zweck</dt>
													<dd>Lädt die Tags, die im Google-Tag-Manager-Container dieser Website eingerichtet sind.</dd>
																																																																																												<dt>Datenschutzerklärung</dt>
												<dd><a href="https://business.safety.google/privacy/" rel="noopener" target="_blank">business.safety.google</a></dd>
																					</dl>
									</li>
																	<li class="silvertrail__service">
										<label class="silvertrail__switch">
											<input
												type="checkbox"
												switch
												value="google-ads"
												data-silvertrail-service
												data-group="marketing"
																							>
											<span class="silvertrail__service-name">Google Ads</span>
										</label>
										<dl class="silvertrail__info">
																																				<dt>Anbieter</dt>
													<dd>Google Ireland Limited, Gordon House, Barrow Street, Dublin 4, Ireland</dd>
																																																<dt>Zweck</dt>
													<dd>Misst Werbe-Conversions und bildet Zielgruppen für Werbung.</dd>
																																																																																												<dt>Datenschutzerklärung</dt>
												<dd><a href="https://business.safety.google/privacy/" rel="noopener" target="_blank">business.safety.google</a></dd>
																					</dl>
									</li>
																	<li class="silvertrail__service">
										<label class="silvertrail__switch">
											<input
												type="checkbox"
												switch
												value="linkedin-insight"
												data-silvertrail-service
												data-group="marketing"
																							>
											<span class="silvertrail__service-name">LinkedIn Insight Tag</span>
										</label>
										<dl class="silvertrail__info">
																																				<dt>Anbieter</dt>
													<dd>LinkedIn Ireland Unlimited Company, Wilton Place, Dublin 2, Ireland</dd>
																																																<dt>Zweck</dt>
													<dd>Misst Conversions und bildet Zielgruppen für LinkedIn-Werbung.</dd>
																																																																																												<dt>Datenschutzerklärung</dt>
												<dd><a href="https://www.linkedin.com/legal/privacy-policy" rel="noopener" target="_blank">www.linkedin.com</a></dd>
																					</dl>
									</li>
																	<li class="silvertrail__service">
										<label class="silvertrail__switch">
											<input
												type="checkbox"
												switch
												value="meta-pixel"
												data-silvertrail-service
												data-group="marketing"
																							>
											<span class="silvertrail__service-name">Meta Pixel</span>
										</label>
										<dl class="silvertrail__info">
																																				<dt>Anbieter</dt>
													<dd>Meta Platforms Ireland Limited, Merrion Road, Dublin 4, D04 X2K5, Ireland</dd>
																																																<dt>Zweck</dt>
													<dd>Misst Conversions und bildet Zielgruppen für Werbung auf Facebook und Instagram.</dd>
																																																																																												<dt>Datenschutzerklärung</dt>
												<dd><a href="https://www.facebook.com/privacy/policy/" rel="noopener" target="_blank">www.facebook.com</a></dd>
																					</dl>
									</li>
																	<li class="silvertrail__service">
										<label class="silvertrail__switch">
											<input
												type="checkbox"
												switch
												value="hubspot"
												data-silvertrail-service
												data-group="marketing"
																							>
											<span class="silvertrail__service-name">HubSpot</span>
										</label>
										<dl class="silvertrail__info">
																																				<dt>Anbieter</dt>
													<dd>HubSpot, Inc.</dd>
																																																<dt>Zweck</dt>
													<dd>Tracks form conversions.</dd>
																																																																																												<dt>Datenschutzerklärung</dt>
												<dd><a href="https://legal.hubspot.com/privacy-policy" rel="noopener" target="_blank">legal.hubspot.com</a></dd>
																					</dl>
									</li>
															</ul>
						</details>
					</li>
									<li class="silvertrail__group">
						<label class="silvertrail__switch">
							<input
								type="checkbox"
								switch
								data-silvertrail-group="external-media"
															>
							<span class="silvertrail__group-name">Externe Medien</span>
						</label>
													<p class="silvertrail__group-text">Videos, Karten und Beiträge, die von anderen Plattformen eingebettet sind. Die Plattform sieht Ihren Besuch, sobald sie laden.</p>
												<details class="silvertrail__details">
							<summary>
								3 Dienste							</summary>
							<ul class="silvertrail__services">
																	<li class="silvertrail__service">
										<label class="silvertrail__switch">
											<input
												type="checkbox"
												switch
												value="youtube"
												data-silvertrail-service
												data-group="external-media"
																							>
											<span class="silvertrail__service-name">YouTube</span>
										</label>
										<dl class="silvertrail__info">
																																				<dt>Anbieter</dt>
													<dd>Google Ireland Limited, Gordon House, Barrow Street, Dublin 4, Ireland</dd>
																																																<dt>Zweck</dt>
													<dd>Zeigt eingebettete YouTube-Videos.</dd>
																																																																																												<dt>Datenschutzerklärung</dt>
												<dd><a href="https://policies.google.com/privacy" rel="noopener" target="_blank">policies.google.com</a></dd>
																					</dl>
									</li>
																	<li class="silvertrail__service">
										<label class="silvertrail__switch">
											<input
												type="checkbox"
												switch
												value="vimeo"
												data-silvertrail-service
												data-group="external-media"
																							>
											<span class="silvertrail__service-name">Vimeo</span>
										</label>
										<dl class="silvertrail__info">
																																				<dt>Anbieter</dt>
													<dd>Vimeo.com, Inc., 330 West 34th Street, 5th Floor, New York, NY 10001, USA</dd>
																																																<dt>Zweck</dt>
													<dd>Zeigt eingebettete Vimeo-Videos.</dd>
																																																																																												<dt>Datenschutzerklärung</dt>
												<dd><a href="https://vimeo.com/privacy" rel="noopener" target="_blank">vimeo.com</a></dd>
																					</dl>
									</li>
																	<li class="silvertrail__service">
										<label class="silvertrail__switch">
											<input
												type="checkbox"
												switch
												value="google-maps"
												data-silvertrail-service
												data-group="external-media"
																							>
											<span class="silvertrail__service-name">Google Maps</span>
										</label>
										<dl class="silvertrail__info">
																																				<dt>Anbieter</dt>
													<dd>Google Ireland Limited, Gordon House, Barrow Street, Dublin 4, Ireland</dd>
																																																<dt>Zweck</dt>
													<dd>Zeigt eingebettete Karten.</dd>
																																																																																												<dt>Datenschutzerklärung</dt>
												<dd><a href="https://policies.google.com/privacy" rel="noopener" target="_blank">policies.google.com</a></dd>
																					</dl>
									</li>
															</ul>
						</details>
					</li>
							</ul>
			<button type="button" class="silvertrail__link silvertrail__save has-background has-text-color" data-silvertrail-action="save">Auswahl speichern</button>
							<section class="silvertrail__trail" data-silvertrail-trail hidden>
					<h3 class="silvertrail__trail-title">Auf dieser Seite geladen</h3>
				</section>
					</div>

		<div class="silvertrail__footer">
			<div class="silvertrail__actions">
				<button type="button" class="silvertrail__button has-background has-text-color" data-silvertrail-action="accept-all">Alle akzeptieren</button>
				<button type="button" class="silvertrail__button has-background has-text-color" data-silvertrail-action="reject-all">Nur notwendige</button>
				<button type="button" class="silvertrail__link has-background has-text-color" data-silvertrail-action="preferences" data-silvertrail-view="entrance">Auswählen</button>
			</div>
		</div>

					<p class="silvertrail__legal">
									<a href="/privacy.html">Datenschutzerklärung</a>
									<a href="/imprint.html">Impressum</a>
							</p>
			</div>

	<button type="button" class="silvertrail__close has-background has-text-color" data-silvertrail-action="close" aria-label="Schließen" hidden>
		<span aria-hidden="true">&times;</span>
	</button>
</dialog>
```
