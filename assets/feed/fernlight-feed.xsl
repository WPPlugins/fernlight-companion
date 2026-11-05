<?xml version="1.0" encoding="UTF-8"?>
<xsl:stylesheet version="1.0"
	xmlns:xsl="http://www.w3.org/1999/XSL/Transform"
	xmlns:atom="http://www.w3.org/2005/Atom">

	<xsl:output method="html" encoding="UTF-8" indent="yes"/>

	<xsl:template match="/">
		<html lang="en">
			<head>
				<meta charset="UTF-8"/>
				<meta name="viewport" content="width=device-width, initial-scale=1"/>
				<title><xsl:value-of select="/rss/channel/title | /atom:feed/atom:title"/></title>
				<style>
					:root {
						color-scheme: light;
						--ink: #2c4a5a;
						--muted: #5f7178;
						--surface: #f4f7fa;
						--line: #dde4e8;
						--accent: #4a7589;
					}

					* { box-sizing: border-box; }

					body {
						margin: 0;
						background: var(--surface);
						color: var(--ink);
						font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
						line-height: 1.65;
					}

					main {
						width: min(760px, calc(100% - 32px));
						margin: 0 auto;
						padding: 56px 0 72px;
					}

					header {
						border-bottom: 1px solid var(--line);
						margin-bottom: 32px;
						padding-bottom: 24px;
					}

					p.kicker {
						letter-spacing: .14em;
						text-transform: uppercase;
						color: var(--muted);
						margin: 0 0 8px;
						font-size: 12px;
						font-weight: 700;
					}

					h1 {
						margin: 0;
						font-family: Georgia, "Times New Roman", serif;
						font-size: clamp(34px, 6vw, 56px);
						font-weight: 400;
						line-height: 1.05;
					}

					.feed-note {
						max-width: 58ch;
						color: var(--muted);
						margin: 16px 0 0;
					}

					.entry {
						background: #fff;
						border: 1px solid var(--line);
						border-radius: 8px;
						margin: 0 0 16px;
						padding: 22px 24px;
					}

					.entry h2 {
						margin: 0 0 8px;
						font-family: Georgia, "Times New Roman", serif;
						font-size: 24px;
						font-weight: 400;
						line-height: 1.2;
					}

					a { color: var(--ink); text-decoration-color: var(--accent); text-underline-offset: 3px; }

					time, .summary {
						color: var(--muted);
						font-size: 14px;
					}
				</style>
			</head>
			<body>
				<main>
					<header>
						<p class="kicker">Fernlight feed</p>
						<h1><xsl:value-of select="/rss/channel/title | /atom:feed/atom:title"/></h1>
						<p class="feed-note">Subscribe with your feed reader, or browse the latest published entries below.</p>
					</header>

					<xsl:for-each select="/rss/channel/item | /atom:feed/atom:entry">
						<article class="entry">
							<h2>
								<a>
									<xsl:attribute name="href">
										<xsl:value-of select="link | atom:link/@href"/>
									</xsl:attribute>
									<xsl:value-of select="title | atom:title"/>
								</a>
							</h2>
							<p class="summary"><xsl:value-of select="description | atom:summary"/></p>
						</article>
					</xsl:for-each>
				</main>
			</body>
		</html>
	</xsl:template>
</xsl:stylesheet>
