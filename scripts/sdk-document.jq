# Writes the document openapi-generator generates the SDK from, out of openapi.json, the API's
# document. Each step sets aside what the SDK doesn't offer or the client sends on every request, or
# what the generated code would read more narrowly than the API answers, and refuses a document
# whose shape the step doesn't know, so that a change there is looked at before the SDK is
# generated. openapi.json itself is what the specs read the SDK's requests against.

def operations(f): .paths |= map_values(map_values(if type == "object" then f else . end));

# Each $ref a value holds.
def refs: [.. | objects | ."$ref"? | strings];

# The references a list of references leads to, the ones themselves among them.
def reachable($document):
  {seen: [], todo: .}
  | until(.todo == [];
      .todo[0] as $ref
      | .todo |= .[1:]
      | if (.seen | index($ref)) != null then .
        else .seen += [$ref] | .todo += ($document | getpath($ref | ltrimstr("#/") | split("/")) | refs)
        end)
  | .seen;

# The schema a reference names.
def named($document): . as $ref | $document | getpath($ref | ltrimstr("#/") | split("/"));

# The SDK takes one credential, which the client sends on every request as a bearer token: an org's
# API key, which most operations take, or the access token of an app a person connected to their
# organization, which the rest take. The document's security is set aside, so that no call takes a
# credential of its own; any other scheme is refused.
[{"bearerAuth": []}] as $key
| [{"appToken": []}] as $token
| if (.components.securitySchemes | keys) != ["appToken", "bearerAuth"]
    or ([.components.securitySchemes[] | {type, scheme}] | unique) != [{"type": "http", "scheme": "bearer"}]
    or .security != $key
    or [.paths[][] | objects | select(has("security") and .security != $key and .security != $token)] != []
  then error("openapi.json's security isn't an API key or an app's access token, each as a bearer token: see what the SDK should offer before generating it")
  else . end
| del(.components.securitySchemes, .security)
| operations(del(.security))

# The client names the version in Xip-Version on every request, so no call takes a version of its
# own.
| .info.version as $version
| if (.components.parameters.XipVersion | .name != "Xip-Version" or .in != "header" or (.required // false) or .schema.enum != [$version]) then
    error("openapi.json's Xip-Version isn't an optional header taking \($version) alone: see how the SDK should offer a choice of versions before generating it")
  else . end
| operations(if has("parameters") then .parameters |= map(select(. != {"$ref": "#/components/parameters/XipVersion"})) else . end)
| del(.components.parameters.XipVersion)
| if [.. | objects | select(.name? == "Xip-Version" or ."$ref"? == "#/components/parameters/XipVersion")] != [] then
    error("openapi.json names Xip-Version somewhere other than its parameter XipVersion: see how the SDK should send it before generating it")
  else . end

# Every call sits in one class, Api\XipSignApi, which XipSign extends.
| del(.tags)
| operations(.tags = ["XipSign"])

# The webhooks are XipSign's requests to your server, which the generator would make into methods
# that post an event to the API. Each carries an event, which the SDK reads as one WebhookEvent,
# what XipSign::verifyWebhook answers. An event of an envelope is WebhookEvent as it is. An event of
# a recipient's turn differs in its type, which is a string in every event read, and in its data,
# which is the envelope with recipient_id, the recipient whose turn it tells of: the event's
# getRecipientId reads that member, by EventRecipient.php. Every event's data is the envelope as
# Envelope has it, member for member, so the event names Envelope there: an event's envelope and a
# call's are one class. The step refuses a webhook whose body is neither of the two.
| "#/components/schemas/WebhookEvent" as $event
| . as $document
| ($event | named($document)) as $envelopeEvent
| .components.schemas.Envelope as $envelope
| if $envelopeEvent.properties.data != $envelope then
    error("WebhookEvent's data isn't the Envelope schema, member for member: see how the SDK should type an event before generating it")
  else . end
| if [[.webhooks[][] | .requestBody.content["application/json"].schema."$ref"] | unique | .[]
      | select(. != $event) | named($document)
      | .properties.data.properties.recipient_id as $recipient
      | select(del(.properties.type, .properties.data) != ($envelopeEvent | del(.properties.type, .properties.data))
          or $recipient.type != "string"
          or .properties.data != ($envelope | .properties.recipient_id = $recipient | .required += ["recipient_id"]))]
      != []
  then error("openapi.json's webhooks don't each carry WebhookEvent, or that event with a recipient_id in its envelope: see which bodies the SDK should type before generating it")
  else . end
| del(.webhooks)
| .components.schemas.WebhookEvent.properties.data = {"$ref": "#/components/schemas/Envelope"}

# Every answer is JSON or, where a call goes through with nothing to answer, a 204, which stands
# beside no success with a body, and none is a redirect: ReadsAnswers.php reads nothing else as an
# answer, and scripts/generate.sh has such a call take a 204 alone.
| if [.paths[][] | objects | .responses[] | select(has("content")) | .content | keys[] | select(. != "application/json")] != []
    or [.paths[][] | objects | .responses | keys[] | select(startswith("3"))] != []
    or [.paths[][] | objects | .responses | to_entries[] | select((.key | startswith("2")) and (.value | has("content") | not) and .key != "204")] != []
    or [.paths[][] | objects | .responses | select(has("204"))
        | select([to_entries[] | select((.key | startswith("2")) and (.value | has("content")))] != [])] != []
  then error("openapi.json answers a media type other than JSON, a success with no body that is no 204, a 204 beside a success with a body, or a redirect: see how the SDK should read it before generating it")
  else . end

# A date-time a call takes in its query would be written by PHP's DateTime to the second, in a form
# of its own: none is taken, and the step refuses one, so that how it is written is looked at first.
| if [.paths[][] | objects | .parameters[]? | select(.in? == "query" and .schema.format? == "date-time")] != [] then
    error("an operation of openapi.json takes a date-time in its query: see how the SDK should write it before generating it")
  else . end

# What no call of the SDK and no webhook body leads to goes, so that no class is written for it and
# the steps below read only what the SDK holds.
| . as $document
| (((.paths | refs) + [$event]) | reachable($document)) as $used
| .components |= with_entries(
    .key as $section
    | .value |= with_entries(select("#/components/\($section)/\(.key)" as $ref | $used | index($ref) != null)))

# A request body is JSON by a reference to one of the schemas, and no schema is both sent and
# answered, so that each step below knows a schema as the one or the other.
| . as $document
| [.paths[][] | objects | select(has("requestBody")) | .requestBody] as $bodies
| if [$bodies[] | select((.content | keys) != ["application/json"] or (.content["application/json"].schema | keys) != ["$ref"])] != [] then
    error("a request body in openapi.json isn't JSON by a reference to one of its schemas: see how the SDK should write it before generating it")
  else . end
| [[$bodies[].content["application/json"].schema."$ref"] | reachable($document)[]] as $sent
| [((([.paths[][] | objects | .responses[]] | refs) + [$event]) | reachable($document))[]] as $answered
| if [$sent[] | select(. as $ref | $answered | index($ref) != null)] != [] then
    error("a schema of openapi.json is both sent and answered: see how the SDK should read and write it before generating it")
  else . end

# A request's member that may be null would be written by the generator as one that can't be sent as
# null: no request member may be null, and the step refuses one, so that how it is sent is looked at.
| if [$sent[] | named($document) | .. | objects
      | select(((.anyOf? // []) | any(.type? == "null")) or ((.type? | type) == "array"))] != []
  then error("a request member of openapi.json may be null: see how the SDK should send null before generating it")
  else . end

# A field an envelope is sent with is one of seven kinds, each of the same members but for the value
# a text field and a checkbox take, a text and a tick, and the label an attachment takes: the seven
# become one shape, its kind one of the seven, its value any JSON value and its label a string,
# which the API checks against the kind, so that a call writes each field as one class.
| ["document", "height", "kind", "page", "recipient", "width", "x", "y"] as $members
| .components.schemas.CreateEnvelope.properties.fields.items as $items
| [$items.oneOf[]?] as $kinds
| [$kinds[].properties.label | select(. != null)] as $labels
| if ($items | keys) != ["oneOf"]
    or [$kinds[] | select(.type != "object" or .additionalProperties != false or (.required | sort) != $members
        or .properties.kind != {"type": "string", "const": .properties.kind.const} or (.properties.kind.const | type) != "string")] != []
    or ([$kinds[].properties.kind.const] | unique | length) != ($kinds | length)
    or ([$kinds[] | .properties | del(.kind, .value, .label)] | unique | length) != 1
    or ($labels | unique | length) != 1
    or ([$kinds[] | .properties | keys - $members] | add | unique) != ["label", "shown_when", "value"]
  then error("openapi.json's fields aren't kinds of one shape, a value and a label: see how the SDK should write them before generating it")
  else . end
| .components.schemas.CreateEnvelope.properties.fields.items = {
    type: "object",
    properties: (($kinds[0].properties | .kind = {type: "string", enum: [$kinds[].properties.kind.const]}) + {value: {}, label: $labels[0]}),
    required: $kinds[0].required,
    additionalProperties: false
  }

# What a signer fills in as they sign is a text or a tick, each naming its field: the two become one
# shape, a field with its text or its tick, which the API checks against the field, so that a call
# writes each as one class.
| .components.schemas.SignSigningRequest.properties.fields.items as $filled
| [$filled.anyOf[]?] as $shapes
| if ($filled | keys) != ["anyOf"]
    or [$shapes[] | select(.type != "object" or .additionalProperties != false or (.properties | has("field") | not)
        or (.required | sort) != (.properties | keys) or (.properties | length) != 2)] != []
    or ([$shapes[].properties.field] | unique | length) != 1
    or ([$shapes[].properties | keys - ["field"]] | unique | length) != ($shapes | length)
  then error("openapi.json's filled fields aren't a field and one value each: see how the SDK should write them before generating it")
  else . end
| .components.schemas.SignSigningRequest.properties.fields.items = {
    type: "object",
    properties: ([$shapes[].properties] | add),
    required: ["field"],
    additionalProperties: false
  }

# What a signing request shows as already filled in is one of five kinds, each with members of its
# own: the five become one class of every member, its kind a string, and templates/ gives the class
# the members of each kind, every one of them needed, from x-kinds. ByKind.php reads it by its kind:
# a known kind is held to its own, and a kind the document doesn't name, as one added later, is
# handed on as it came, since its members may bear the names of a known kind's with another type.
| .components.schemas.SigningRequest.properties.filled.items.properties.value as $value
| [$value.oneOf[]?] as $shapes
| if ($value | keys) != ["oneOf"]
    or [$shapes[] | select(.type != "object" or .additionalProperties != false or (.required | sort) != (.properties | keys)
        or .properties.kind != {"type": "string", "const": .properties.kind.const} or (.properties.kind.const | type) != "string")] != []
    or ([$shapes[].properties.kind.const] | unique | length) != ($shapes | length)
    or [$shapes[] | (.properties.kind.const, (.properties | keys[])) | select(test("^[a-z0-9_]+$") | not)] != []
    or [$shapes[].properties[] | select((.type | type) != "string")] != []
    or ([$shapes[].properties | del(.kind) | to_entries[]] | group_by(.key) | any(map(.value) | unique | length > 1))
  then error("openapi.json's filled values aren't kinds, each with members of its own and none that may be null: see how the SDK should read them before generating it")
  else . end
| .components.schemas.SigningRequest.properties.filled.items.properties.value = {
    type: "object",
    properties: (([$shapes[].properties] | add) | .kind = {type: "string"}),
    required: ["kind"],
    additionalProperties: false,
    "x-kinds": ([$shapes[] | "'\(.properties.kind.const)' => [\(.required - ["kind"] | map("'\(.)'") | join(", "))]"] | join(", "))
  }

# What is left of a oneOf or an anyOf says a member may be null.
| if [.components.schemas | .. | objects | select(has("allOf") or has("oneOf"))] != []
    or [.components.schemas | .. | objects | select(has("anyOf")) | select((.anyOf | length) != 2 or .anyOf[1] != {"type": "null"})] != []
  then error("openapi.json's schemas hold a choice of shapes this filter doesn't know: see how the SDK should read it before generating it")
  else . end

# An address an answer holds is its own credential, which reads or opens what it names with no key:
# SealedCopyDownload's url reads the sealed copy, SigningSession's embed_url opens the signing page
# as its signer, DraftCreated's prepare_url opens the draft and the link of a signing request's
# document reads that document. scripts/generate.sh has the classes that print one hide it, by
# Unprinted.php, so the step refuses a document whose answers hold an address anywhere else. Those
# addresses and a new webhook's secret are marked, with the class that holds each, so that
# templates/ keeps each wrapped, out of what var_export, a cast and a trace show.
| [.components.schemas | to_entries[]
    | select("#/components/schemas/\(.key)" as $ref | $answered | index($ref) != null)
    | .key as $name
    | .value | paths(objects | .format? == "uri") | "\($name).\(map(tostring) | join("."))"]
  as $addresses
| if ($addresses | sort) != ["DraftCreated.properties.prepare_url.anyOf.0", "SealedCopyDownload.properties.url",
    "SigningRequest.properties.documents.items.properties.link.properties.url", "SigningSession.properties.embed_url.anyOf.0"] then
    error("openapi.json's answers hold an address other than the sealed copy's, the signing session's, the draft's and a signing request's documents': see which are credentials before generating it")
  else . end
| if .components.schemas.WebhookCreated.properties.secret.anyOf[0].type? != "string"
  then error("openapi.json's new webhook has no secret where the SDK wraps it: see which are credentials before generating it")
  else . end
| .components.schemas |= reduce ($addresses + ["WebhookCreated.properties.secret.anyOf.0"] | .[] | split(".") | map(tonumber? // .)) as $path
    (.; setpath($path + ["x-xipsign-credential"]; true)
      | setpath((if $path[-2] == "anyOf" then $path[:-4] else $path[:-2] end) + ["x-xipsign-holds-credential"]; true))

# An answer may gain a value of a set within its version, which the SDK reads rather than refuses:
# each enum and const under the answered schemas is set aside, and its value is read as the string it
# is, and each answered schema is opened, as the document's Additions rule allows an answer to gain
# a member.
| if [.components.schemas | .. | objects | select((.enum? | type) == "array" or has("const")) | select(.type != "string")] != [] then
    error("an enum or a const under openapi.json's schemas isn't on a string: see how the SDK should read it before generating it")
  else . end
| .components.schemas |= with_entries(
    if "#/components/schemas/\(.key)" as $ref | $answered | index($ref) != null then
      .value |= walk(
        if type == "object" and .type? == "string" then del(.enum, .const) else . end
        | if type == "object" and .additionalProperties? == false then del(.additionalProperties) else . end)
    else . end)

# The generator drops the description of a nullable member and keeps that of the schema inside it,
# so the description moves in. A nullable member is one the document writes as anyOf a schema and
# null.
| .components.schemas |= walk(
    if type == "object" and has("description") and (.anyOf? | type == "array")
    then .description as $text | .anyOf[0] += {description: $text} | del(.description)
    else . end)

# An integer the document lets pass 32 bits, such as a document's size in bytes, is an int64, as the
# class's formats record it: PHP's int holds it on a 64-bit machine.
| walk(
    if type == "object"
       and (.type? == "integer" or ((.type? | type) == "array" and (.type | index("integer")) != null))
       and (.maximum // 9007199254740991) > 2147483647 and (has("format") | not)
    then .format = "int64"
    else . end)

# The generator has each member check the document's limits as it is set, an answer's values too,
# and a time, once read, no longer matches its own pattern: the limits under the schemas are set
# aside, and the API checks what it is sent. A call's parameters keep theirs.
| .components.schemas |= walk(
    if type == "object" then
      with_entries(select(
        (.value | type) == "object"
        or (.key | IN("pattern", "minLength", "maxLength", "minimum", "maximum", "exclusiveMinimum", "exclusiveMaximum", "minItems", "maxItems", "uniqueItems", "multipleOf") | not)))
    else . end)
