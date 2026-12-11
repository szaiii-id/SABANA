import { describe, it, expect } from 'vitest';

/**
 * SEO baseline guard (Section 9): the static shell served to crawlers must
 * carry description/OG/Twitter/canonical metadata and the public directory
 * must ship robots.txt + sitemap.xml for the public routes.
 */

const htmlModules = import.meta.glob<string>('../../index.html', {
  query: '?raw',
  import: 'default',
  eager: true,
});
const robotsModules = import.meta.glob<string>('../../public/robots.txt', {
  query: '?raw',
  import: 'default',
  eager: true,
});
const sitemapModules = import.meta.glob<string>('../../public/sitemap.xml', {
  query: '?raw',
  import: 'default',
  eager: true,
});

const html = Object.values(htmlModules)[0] ?? '';
const robots = Object.values(robotsModules)[0] ?? '';
const sitemap = Object.values(sitemapModules)[0] ?? '';

describe('SEO baseline', () => {
  it('index.html memiliki meta description berbahasa Indonesia', () => {
    expect(html).toMatch(/<meta\s+name="description"\s+content="[^"]{50,}"/s);
  });

  it('index.html memiliki canonical dan Open Graph/title dasar', () => {
    expect(html).toContain('<link rel="canonical"');
    expect(html).toContain('property="og:title"');
    expect(html).toContain('property="og:description"');
    expect(html).toContain('property="og:type"');
    expect(html).toContain('property="og:url"');
    expect(html).toContain('name="twitter:card"');
  });

  it('robots.txt mengizinkan publik dan memblokir area privat', () => {
    expect(robots).toContain('Allow: /');
    expect(robots).toContain('Disallow: /dashboard');
    expect(robots).toContain('Sitemap:');
  });

  it('sitemap.xml memuat rute publik utama', () => {
    expect(sitemap).toContain('<urlset');
    expect(sitemap).toContain('<loc>https://sabana.id/</loc>');
    expect(sitemap).toContain('<loc>https://sabana.id/login</loc>');
    expect(sitemap).toContain('<loc>https://sabana.id/register</loc>');
  });
});
