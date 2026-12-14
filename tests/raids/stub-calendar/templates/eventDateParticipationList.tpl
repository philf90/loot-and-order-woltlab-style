{* TEST-STUB: Teilnehmerliste *}
<ul class="stubParticipantList">
	{foreach from=$participantList item=participant}
		<li data-user-id="{$participant->userID}">{$participant->getUserProfile()->username}: {$participant->decision} ({#$participant->participants})</li>
	{/foreach}
</ul>
