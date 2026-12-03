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
		<h2 id="silvertrail-title" class="silvertrail__title" tabindex="-1" autofocus>Privacy settings</h2>

		<div class="silvertrail__view" data-silvertrail-view="entrance">
			<p class="silvertrail__text">We use cookies and similar technologies. Some are needed for this site to work. Everything else only runs if you agree.</p>
		</div>

		<div class="silvertrail__view" data-silvertrail-view="preferences" hidden>
			<p class="silvertrail__text">Choose what may run on this site. You can change it at any time.</p>
			<p class="silvertrail__note" data-silvertrail-gpc hidden>Your browser sends Global Privacy Control, so only essential services run unless you allow more here.</p>
			<ul class="silvertrail__groups">
									<li class="silvertrail__group">
						<label class="silvertrail__switch">
							<input
								type="checkbox"
								switch
								data-silvertrail-group="essential"
								checked disabled							>
							<span class="silvertrail__group-name">Essential</span>
						</label>
													<p class="silvertrail__group-text">Needed for the site to work. They are always on.</p>
												<details class="silvertrail__details">
							<summary>
								1 service							</summary>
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
																																				<dt>Provider</dt>
													<dd>The owner of this site</dd>
																																																<dt>Purpose</dt>
													<dd>Stores your consent choices.</dd>
																																																<dt>Cookies</dt>
													<dd>silvertrail</dd>
																																																<dt>Lifetime</dt>
													<dd>6 months</dd>
																																														<dt>Privacy policy</dt>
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
							<span class="silvertrail__group-name">Statistics</span>
						</label>
													<p class="silvertrail__group-text">Show us how visitors use this site, so we can improve it.</p>
												<details class="silvertrail__details">
							<summary>
								1 service							</summary>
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
																																				<dt>Provider</dt>
													<dd>Google Ireland Limited, Gordon House, Barrow Street, Dublin 4, Ireland</dd>
																																																<dt>Purpose</dt>
													<dd>Measures how visitors use this site.</dd>
																																																																																												<dt>Privacy policy</dt>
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
													<p class="silvertrail__group-text">Measure ads and show you ads that fit your interests, also on other sites.</p>
												<details class="silvertrail__details">
							<summary>
								5 services							</summary>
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
																																				<dt>Provider</dt>
													<dd>Google Ireland Limited, Gordon House, Barrow Street, Dublin 4, Ireland</dd>
																																																<dt>Purpose</dt>
													<dd>Loads the tags configured in this site’s Google Tag Manager container.</dd>
																																																																																												<dt>Privacy policy</dt>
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
																																				<dt>Provider</dt>
													<dd>Google Ireland Limited, Gordon House, Barrow Street, Dublin 4, Ireland</dd>
																																																<dt>Purpose</dt>
													<dd>Measures ad conversions and builds audiences for advertising.</dd>
																																																																																												<dt>Privacy policy</dt>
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
																																				<dt>Provider</dt>
													<dd>LinkedIn Ireland Unlimited Company, Wilton Place, Dublin 2, Ireland</dd>
																																																<dt>Purpose</dt>
													<dd>Measures conversions and builds audiences for LinkedIn ads.</dd>
																																																																																												<dt>Privacy policy</dt>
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
																																				<dt>Provider</dt>
													<dd>Meta Platforms Ireland Limited, Merrion Road, Dublin 4, D04 X2K5, Ireland</dd>
																																																<dt>Purpose</dt>
													<dd>Measures conversions and builds audiences for Facebook and Instagram ads.</dd>
																																																																																												<dt>Privacy policy</dt>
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
																																				<dt>Provider</dt>
													<dd>HubSpot, Inc.</dd>
																																																<dt>Purpose</dt>
													<dd>Tracks form conversions.</dd>
																																																																																												<dt>Privacy policy</dt>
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
							<span class="silvertrail__group-name">External media</span>
						</label>
													<p class="silvertrail__group-text">Videos, maps and posts embedded from other platforms. The platform can see your visit when they load.</p>
												<details class="silvertrail__details">
							<summary>
								3 services							</summary>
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
																																				<dt>Provider</dt>
													<dd>Google Ireland Limited, Gordon House, Barrow Street, Dublin 4, Ireland</dd>
																																																<dt>Purpose</dt>
													<dd>Shows embedded YouTube videos.</dd>
																																																																																												<dt>Privacy policy</dt>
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
																																				<dt>Provider</dt>
													<dd>Vimeo.com, Inc., 330 West 34th Street, 5th Floor, New York, NY 10001, USA</dd>
																																																<dt>Purpose</dt>
													<dd>Shows embedded Vimeo videos.</dd>
																																																																																												<dt>Privacy policy</dt>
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
																																				<dt>Provider</dt>
													<dd>Google Ireland Limited, Gordon House, Barrow Street, Dublin 4, Ireland</dd>
																																																<dt>Purpose</dt>
													<dd>Shows embedded maps.</dd>
																																																																																												<dt>Privacy policy</dt>
												<dd><a href="https://policies.google.com/privacy" rel="noopener" target="_blank">policies.google.com</a></dd>
																					</dl>
									</li>
															</ul>
						</details>
					</li>
							</ul>
			<button type="button" class="silvertrail__link silvertrail__save has-background has-text-color" data-silvertrail-action="save">Save choices</button>
							<section class="silvertrail__trail" data-silvertrail-trail hidden>
					<h3 class="silvertrail__trail-title">Loaded on this page</h3>
				</section>
					</div>

		<div class="silvertrail__footer">
			<div class="silvertrail__actions">
				<button type="button" class="silvertrail__button has-background has-text-color" data-silvertrail-action="accept-all">Accept all</button>
				<button type="button" class="silvertrail__button has-background has-text-color" data-silvertrail-action="reject-all">Only essential</button>
				<button type="button" class="silvertrail__link has-background has-text-color" data-silvertrail-action="preferences" data-silvertrail-view="entrance">Choose</button>
			</div>
		</div>

					<p class="silvertrail__legal">
									<a href="/privacy.html">Privacy policy</a>
									<a href="/imprint.html">Imprint</a>
							</p>
			</div>

	<button type="button" class="silvertrail__close has-background has-text-color" data-silvertrail-action="close" aria-label="Close" hidden>
		<span aria-hidden="true">&times;</span>
	</button>
</dialog>
```
