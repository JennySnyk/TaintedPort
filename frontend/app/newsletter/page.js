'use client';

import { useEffect, useRef } from 'react';
import Input from '@/components/Input';
import Button from '@/components/Button';

export default function NewsletterPage() {
  const inviteRef = useRef(null);

  // Invite links look like /newsletter#invite=Maria — show who sent them.
  useEffect(() => {
    const params = new URLSearchParams(window.location.hash.slice(1));
    const invitedBy = params.get('invite');
    if (invitedBy && inviteRef.current) {
      inviteRef.current.innerHTML = `<strong>${invitedBy}</strong> invited you to join the wine club`;
    }
  }, []);

  // Same-origin /api/newsletter/subscribe (not the api.* subdomain).
  return (
    <div className="min-h-screen bg-pattern">
      <div className="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <h1 className="text-4xl font-bold mb-3">
          <span className="gradient-text">Wine Club</span> Newsletter
        </h1>
        <p className="text-zinc-400 mb-4">
          Get our monthly selection of Portuguese wines, tasting notes and
          members-only offers straight to your inbox.
        </p>
        <p ref={inviteRef} className="text-zinc-300 mb-10" />

        <div className="bg-dark-card border border-dark-border rounded-xl p-6 sm:p-8">
          <form action="/api/newsletter/subscribe" method="POST">
            <div className="space-y-5">
              <Input
                label="Name"
                name="name"
                type="text"
                placeholder="Your first name"
                required
              />

              <Input
                label="Email"
                name="email"
                type="text"
                placeholder="you@example.com"
                required
              />

              <div className="pt-2">
                <Button type="submit" size="lg" className="w-full">
                  Subscribe
                </Button>
              </div>
            </div>
          </form>
        </div>

        <p className="text-center text-zinc-600 text-xs mt-6">
          You can unsubscribe at any time.
        </p>
      </div>
    </div>
  );
}
