Project:

HealthPars AI Assistant

Purpose:

WordPress AI Chat Plugin

Backend:

n8n

RAG

OpenAI

Cloudflare Tunnel

Current workflow MUST NOT change.

Plugin communicates with:

https://n8n.healthpars.com

Current webhook payload:

{
    "question":"",
    "sessionId":"",
    "site_url":""
}

Expected response:

[
{
"answer":"",
"sources":[]
}
]
