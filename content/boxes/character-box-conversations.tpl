{if MODULE_CONVERSATION && $__wcf->session->getPermission('user.conversation.canUseConversation')}
			<li>
				<a href="{link controller='ConversationList'}{/link}" class="boxMenuLink">
					{icon name='comments' type='solid'}
					<span class="boxMenuLinkTitle">{lang}wcf.conversation.conversations{/lang}</span>
					{if $__wcf->getConversationHandler()->getUnreadConversationCount()}
						<span class="boxMenuLinkOutstandingItems badge badgeUpdate">{#$__wcf->getConversationHandler()->getUnreadConversationCount()}</span>
					{/if}
				</a>
			</li>
		{/if}
