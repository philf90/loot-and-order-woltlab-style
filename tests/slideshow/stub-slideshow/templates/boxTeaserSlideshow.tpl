{* TEST-STUB, nicht das Plugin (README.md). {@…} steht nur dort, wo auch das Original nicht maskiert. *}
{if $slideshowEntries|count}
<div class="slideshowBox" data-legacy="{if $legacyLayout}1{else}0{/if}" data-stretch="{if $stretchWidth}1{else}0{/if}" data-full="{if $fullSize}1{else}0{/if}">
	<ul id="{$slideshowContainerID}" class="slideshowPro">
		{foreach from=$slideshowEntries item=slide}
			<li class="slideshowItem{if $slide->centerContent} centerContent{/if}" data-id="{@$slide->entryID}">
				<header data-background="{if $slide->headerWithBackground}1{/if}{if $slide->headerLightBackground}2{/if}"{if !$slide->textColor|empty} style="color: {$slide->textColor}"{/if}>
					{if !$slide->getForegroundImageUrl()|empty}<img class="foregroundImage" style="width: {$slide->getForegroundImageWidth()}" src="{@$slide->getForegroundImageUrl()}" alt="">{/if}
					<h1>{@$slide->getTitle()}</h1>
					<p>{@$slide->getMessage()}</p>
				</header>
				{if $slide->getUrl() != '' && !$slide->linkImage}
					<a href="{$slide->getUrl()}" class="slideshowMore" title="{@$slide->subject}"{if $slide->openExternal} target="_blank"{/if}>{@$slide->getButtonText()}</a>
				{/if}
				<div class="slideshowBackgroundImage" style="background-image: url('{@$slide->getBackgroundImageUrl()}');"></div>
			</li>
		{/foreach}
	</ul>
	<script>const {$slideshowContainerID} = 'stub'; document.getElementById('{$slideshowContainerID}').dataset.script = {$slideshowContainerID};</script>
</div>
{/if}
