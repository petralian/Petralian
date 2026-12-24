import dynamic from "next/dynamic";
import { notFound } from "next/navigation";
import type { Metadata } from "next";
import Image from "next/image";
import Link from "next/link";
import { preload } from "react-dom";
import "../article.css";
import { MDXRemote } from "next-mdx-remote/rsc";
import rehypeRaw from "rehype-raw";
import remarkGfm from "remark-gfm";
import { format, parseISO } from "date-fns";
import {
  getAllPosts,
  getPost,
  getPostLastModified,
  isPostPreviewAuthorized,
  isPostPublished,
} from "@/lib/posts";
import { getTopicUrl } from "@/lib/tag-slug";
import FormatBadge from "@/components/FormatBadge";
import { SITE_NAME, SITE_URL, AUTHOR_NAME } from "@/lib/constants";
import { absoluteAssetUrl, absoluteSocialShareUrl, extractFaqPairs } from "@/lib/seo";
import RelatedPosts from "@/components/RelatedPosts";
import SiteTrailBar from "@/components/SiteTrailBar";
import { postDiagramComponents } from "@/components/diagram/post-diagram-components";
import ProseImage from "@/components/ProseImage";
import { extractHeadings, buildOutlineNav, shouldShowOutline } from "@/lib/extract-headings";
import { rehypeHeadingIds } from "@/lib/rehype-heading-ids";
import { rehypeFigureCaptions } from "@/lib/rehype-figure-captions";
import { rehypeImageDimensions } from "@/lib/rehype-image-dimensions";

const PostOutline = dynamic(() => import("@/components/PostOutline"));
const SubscribeBox = dynamic(() => import("@/components/SubscribeBox"));
const TaskListEnhancer = dynamic(() => import("@/components/TaskListEnhancer"));

export const revalidate = 3600;

export async function generateStaticParams() {
  return getAllPosts().map((post) => ({ slug: post.slug }));
}

function previewTokenFromSearch(
  searchParams: { preview?: string | string[] } | undefined
): string | undefined {
  const raw = searchParams?.preview;
  if (typeof raw === "string") return raw;
  if (Array.isArray(raw)) return raw[0];
  return undefined;
}

export async function generateMetadata({
  params,
  searchParams,
}: {
  params: Promise<{ slug: string }>;
  searchParams: Promise<{ preview?: string | string[] }>;
}): Promise<Metadata> {
  const { slug } = await params;
  const sp = await searchParams;
  const allowUnpublished = isPostPreviewAuthorized(previewTokenFromSearch(sp));
  try {
    const post = getPost(slug, { allowUnpublished });
    const postUrl = `${SITE_URL}/posts/${slug}`;
    const modified = getPostLastModified(slug, post.date).toISOString();
    const ogImage = absoluteSocialShareUrl(post.featured_image);
    return {
      title: post.seo_title || post.title,
      description: post.seo_description || post.excerpt,
      authors: [{ name: AUTHOR_NAME, url: `${SITE_URL}/about` }],
      keywords: post.tags.length > 0 ? post.tags : undefined,
      alternates: { canonical: postUrl },
      openGraph: {
        title: post.seo_title || post.title,
        description: post.seo_description || post.excerpt,
        type: "article",
        url: postUrl,
        publishedTime: post.date,
        modifiedTime: modified,
        authors: [`${SITE_URL}/about`],
        siteName: SITE_NAME,
        ...(ogImage && { images: [ogImage] }),
      },
      twitter: {
        card: "summary_large_image",
        title: post.seo_title || post.title,
        description: post.seo_description || post.excerpt,
        ...(ogImage && { images: [ogImage] }),
      },
      ...(!isPostPublished(post.date) && {
        robots: { index: false, follow: false },
      }),
    };
  } catch {
    return {};
  }
}

function formatDate(dateStr: string): string {
  try {
    return format(parseISO(dateStr), "MMMM d, yyyy");
  } catch {
    return dateStr;
  }
}

export default async function PostPage({
  params,
  searchParams,
}: {
  params: Promise<{ slug: string }>;
  searchParams: Promise<{ preview?: string | string[] }>;
}) {
  const { slug } = await params;
  const sp = await searchParams;
  const allowUnpublished = isPostPreviewAuthorized(previewTokenFromSearch(sp));

  let post;
  try {
    post = getPost(slug, { allowUnpublished });
  } catch {
    notFound();
  }

  if (post.featured_image?.startsWith("/")) {
    preload(post.featured_image, { as: "image" });
  }

  const allPosts = getAllPosts();
  const postUrl = `${SITE_URL}/posts/${post.slug}`;
  const modifiedIso = getPostLastModified(post.slug, post.date).toISOString();
  const heroUrl = absoluteSocialShareUrl(post.featured_image);
  const headings = extractHeadings(post.content);
  const navHeadings = buildOutlineNav(headings);
  const showOutline = shouldShowOutline(navHeadings);
  const faqPairs = extractFaqPairs(post.content);

  const blogPostingSchema = {
    "@context": "https://schema.org",
    "@type": "BlogPosting",
    "@id": postUrl,
    headline: post.title,
    description: post.seo_description || post.excerpt,
    url: postUrl,
    datePublished: post.date,
    dateModified: modifiedIso,
    author: {
      "@type": "Person",
      "@id": `${SITE_URL}/#person`,
      name: AUTHOR_NAME,
      url: `${SITE_URL}/about`,
    },
    publisher: {
      "@type": "Person",
      "@id": `${SITE_URL}/#person`,
      name: AUTHOR_NAME,
    },
    mainEntityOfPage: {
      "@type": "WebPage",
      "@id": postUrl,
    },
    isPartOf: { "@id": `${SITE_URL}/#website` },
    ...(heroUrl && { image: heroUrl }),
    ...(post.tags.length > 0 && { keywords: post.tags.join(", ") }),
  };

  const faqSchema =
    faqPairs.length > 0
      ? {
          "@context": "https://schema.org",
          "@type": "FAQPage",
          mainEntity: faqPairs.map((f) => ({
            "@type": "Question",
            name: f.question,
            acceptedAnswer: {
              "@type": "Answer",
              text: f.answer,
            },
          })),
        }
      : null;

  return (
    <>
      <script
        type="application/ld+json"
        dangerouslySetInnerHTML={{ __html: JSON.stringify(blogPostingSchema) }}
      />
      {faqSchema && (
        <script
          type="application/ld+json"
          dangerouslySetInnerHTML={{ __html: JSON.stringify(faqSchema) }}
        />
      )}
      <SiteTrailBar
        fullWidth
        items={[
          { label: "Home", href: "/" },
          { label: "Writing", href: "/posts" },
          ...(post.tags[0]
            ? [
              {
                label: post.tags[0],
                href: getTopicUrl(post.tags[0]),
              },
            ]
            : []),
          { label: post.title },
        ]}
      />
      <section className="post-hero">
        <div className="post-hero-inner">
          {post.featured_image && (
            <div className="post-hero-right">
              <Image
                src={post.featured_image}
                alt={post.featured_image_alt || post.title}
                fill
                priority
                fetchPriority="high"
                className="post-card-image"
                sizes="(max-width: 860px) 100vw, min(50vw, 600px)"
              />
            </div>
          )}
          <div className="post-hero-left">
            <h1 className="post-hero-title">{post.title}</h1>
            {post.format && (
              <div className="post-hero-format">
                <FormatBadge format={post.format} />
              </div>
            )}
            {post.best_for && (
              <p className="post-hero-best-for">
                <span className="post-hero-best-for-label">Best for</span>
                {post.best_for}
              </p>
            )}
            {post.excerpt && (
              <p className="post-hero-excerpt">{post.excerpt}</p>
            )}
            <div className="post-hero-meta">
              <time dateTime={post.date}>{formatDate(post.date)}</time>
              <span className="post-hero-meta-sep">&middot;</span>
              <span>{post.readingTime}</span>
            </div>
            {post.tags.length > 0 && (
              <div className="post-hero-tags">
                {post.tags.map((tag) => (
                  <Link
                    key={tag}
                    href={getTopicUrl(tag)}
                    className="post-hero-tag"
                  >
                    {tag}
                  </Link>
                ))}
              </div>
            )}
          </div>
        </div>
      </section>

      <div
        className={`article-body-wrap${showOutline ? " article-body-wrap--has-outline" : ""}`}
      >
        {showOutline && <PostOutline headings={navHeadings} />}
        <div className="article-body-main">
          <article className="prose prose-lg max-w-none">
            <MDXRemote
              source={post.content}
              components={{ ...postDiagramComponents, img: ProseImage }}
              options={{
                mdxOptions: {
                  format: "md",
                  remarkPlugins: [remarkGfm],
                  rehypePlugins: [
                    rehypeRaw,
                    rehypeHeadingIds,
                    rehypeImageDimensions,
                    rehypeFigureCaptions,
                  ],
                },
              }}
            />
          </article>
          <TaskListEnhancer slug={slug} />
          <SubscribeBox />
        </div>
      </div>

      <RelatedPosts
        currentSlug={post.slug}
        currentTags={post.tags}
        currentCategory={post.category}
        currentSeries={post.series}
        relatedPostSlugs={post.related_posts}
        allPosts={allPosts}
      />
    </>
  );
}