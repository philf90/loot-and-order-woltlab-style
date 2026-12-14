{* TEST-STUB: Teilnahme-Formular mit den Feld-IDs und dem Event des Kalenders (tests/raids/stub-calendar/README.md) *}
<section class="section">
	<header class="sectionHeader"><h2 class="sectionTitle">Teilnahme (Stub)</h2></header>
	{if $eventDate->canAddParticipant()}
		<dl>
			<dt>Benutzer</dt>
			<dd><label><input type="radio" name="eventDateParticipationUsername" value="0" checked> {$__wcf->getUser()->username}</label></dd>
			<dd><label for="eventDateParticipationUsernameSearchField"><input type="radio" name="eventDateParticipationUsername" value="1"> <input type="text" class="medium" id="eventDateParticipationUsernameSearchField"></label></dd>
		</dl>
	{/if}
	<dl id="eventDateParticipationDecisionContainer">
		<dt><label for="eventDateParticipationDecision">Entscheidung</label></dt>
		<dd><select id="eventDateParticipationDecision">
			<option value="">Keine Auswahl</option>
			<option value="yes">Ja</option>
			<option value="maybe">Vielleicht</option>
			<option value="no">Nein</option>
		</select></dd>
	</dl>
	<dl id="eventDateParticipationCompanionsContainer">
		<dt><label for="eventDateParticipationCompanions">Begleiter</label></dt>
		<dd><input type="number" id="eventDateParticipationCompanions" value="0" min="0" max="5" class="tiny"></dd>
	</dl>
	{event name='eventDateParticipation'}
</section>
