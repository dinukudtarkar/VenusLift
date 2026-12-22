import React from "react";
import "./AboutUs.css";
import aboutImage from "../../assets/images/herobg.png"; // swap for your own "modern elevator" photo

const STATS = [
  { value: "25+", label: "Years of Excellence" },
  { value: "500+", label: "Projects Completed" },
  { value: "300+", label: "Happy Clients" },
  { value: "24/7", label: "Service Support" },
  { value: "100%", label: "Quality Assurance" },
];

interface AboutUsPageProps {
  /** Where the "Know More" button goes (route or #section id). */
  ctaHref?: string;
}

const AboutUsPage: React.FC<AboutUsPageProps> = ({ ctaHref = "#contact" }) => {
  return (
    <main className="about-page">
      {/* ===== Page banner ===== */}
      <header className="about-banner">
        <div className="about-container">
          <nav className="about-breadcrumb" aria-label="Breadcrumb">
            <a href="/">Home</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">About Us</span>
          </nav>
          <h1 className="about-title" id="about-heading">
            <span className="about-title-line">Lifting Lives With</span>
            <span className="about-title-line about-title-gold">
              Innovation &amp; Care
            </span>
          </h1>
        </div>
      </header>

      {/* ===== Story ===== */}
      <section className="about-story" aria-labelledby="about-heading">
        <div className="about-container about-story-grid">
          <figure className="about-media">
            <img
              src={aboutImage}
              alt="Modern elevator by Venus Lift"
              loading="lazy"
            />
            <figcaption className="about-badge">
              <strong>25+</strong>
              <span>Years of Excellence</span>
            </figcaption>
          </figure>

          <div className="about-text">
            <p className="about-lead">
              Venus Lift is a trusted and growing name in the elevator and
              vertical transportation industry, dedicated to delivering safe,
              reliable, and high-quality lift solutions for residential,
              commercial, industrial, and institutional applications.
            </p>
            <p>
              With a strong commitment to safety, innovation, quality, and
              customer satisfaction, we strive to provide elevator systems that
              combine advanced technology with superior performance.
            </p>
            <p>
              At Venus Lift, we understand that every building has unique
              requirements. Our team of experienced professionals works closely
              with clients to understand their specific needs and provide
              customized elevator solutions that are efficient, comfortable,
              durable, and cost-effective.
            </p>

            <a className="about-btn" href={ctaHref}>
              <span>Know More</span>
              <svg
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                strokeWidth="2"
                aria-hidden="true"
              >
                <path d="M5 12h14M12 5l7 7-7 7" />
              </svg>
            </a>
          </div>
        </div>
      </section>

      {/* ===== Stats ===== */}
      <section className="about-stats" aria-label="Venus Lift in numbers">
        <dl className="about-container about-stats-grid">
          {STATS.map((s) => (
            <div className="about-stat" key={s.label}>
              <dt>{s.label}</dt>
              <dd>{s.value}</dd>
            </div>
          ))}
        </dl>
      </section>
    </main>
  );
};

export default AboutUsPage;
