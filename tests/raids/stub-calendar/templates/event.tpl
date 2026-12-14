{* TEST-STUB: Terminseite mit den Template-Events des Kalenders (eventData in dl.plain.dataList, afterMessageText in div.section.htmlContent) *}
{include file='header'}

<div class="section">
	<h1 class="contentTitle">Stub-Termin #{$eventDate->eventDateID}</h1>
	<dl class="plain dataList stubEventData">
		<dt>Kategorie</dt>
		<dd>{$event->getCategory()->getTitle()}</dd>
		{event name='eventData'}
	</dl>
</div>

{* wie im Kalender (Testinstanz 2026-12-14): afterMessageText innerhalb von div.section.htmlContent *}
<div class="section htmlContent stubMessage">
	<p>Beschreibung des Termins.</p>
	{event name='afterMessageText'}
</div>

<div class="section">
	<button type="button" id="stubParticipate" class="button">Teilnehmen (Stub)</button>
	<div id="stubDialog" hidden></div>
	<div id="calendarParticipationContainer" class="jsObjectActionContainer">
		{include file='eventDateParticipationList'}
	</div>
</div>

<script data-relocate="true">
(function () {
	const base = window.WSC_RPC_API_URL + "stubcalendar/dates/{$eventDate->eventDateID}";
	const dialog = document.getElementById("stubDialog");
	function backend(callback) {
		require(["WoltLabSuite/Core/Ajax/Backend"], callback);
	}
	function submit() {
		const api = { _ui: { element: { decision: $("#eventDateParticipationDecision"), companions: $("#eventDateParticipationCompanions") } } };
		const data = { api: api, isValid: true };
		WCF.System.Event.fireEvent("Calendar.Event.Date.Participation.Manager", "validate", data);
		if (!data.isValid) {
			return;
		}
		const body = { decision: api._ui.element.decision.val(), companions: parseInt(api._ui.element.companions.val() || "0", 10) };
		backend(function (Backend) {
			Backend.prepareRequest(base + "/save").post(body).fetchAsJson().then(function (result) {
				$("#calendarParticipationContainer").html(result.template);
				dialog.hidden = true;
				$(dialog).empty();
			});
		});
	}
	document.getElementById("stubParticipate").addEventListener("click", function () {
		backend(function (Backend) {
			Backend.prepareRequest(base + "/form").get().fetchAsJson().then(function (result) {
				$(dialog).html(result.template + '<button type="button" id="stubSubmit" class="button buttonPrimary">Speichern (Stub)</button>');
				dialog.hidden = false;
				document.getElementById("stubSubmit").addEventListener("click", submit);
			});
		});
	});
})();
</script>

{include file='footer'}
