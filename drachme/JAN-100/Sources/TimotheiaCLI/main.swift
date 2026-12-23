import Foundation
import Timotheia
#if canImport(Glibc)
import Glibc
#elseif canImport(Darwin)
import Darwin
#endif

// Command-line smoke entry point. Read and plan only: nothing here signs,
// sends, or moves funds.
//
//   timotheia info
//   timotheia templates
//   timotheia read <agreementId> [chain]
//   timotheia plan <plain words...>
//   timotheia preview <to> <calldataHex> [chain]
//   timotheia plan-template <template> <payer> <payee> <amount> [chain]

func fail(_ message: String, code: Int32) -> Never {
    FileHandle.standardError.write(Data((message + "\n").utf8))
    exit(code)
}

let args = Array(CommandLine.arguments.dropFirst())
guard let command = args.first else {
    fail("usage: info | templates | read <id> [chain] | plan <words...> | "
        + "preview <to> <data> [chain] | plan-template <template> <payer> <payee> <amount> [chain]",
         code: 2)
}

let needed: Int
switch command {
case "read", "plan": needed = 2
case "preview": needed = 3
case "plan-template": needed = 5
default: needed = 1
}
if args.count < needed {
    fail("missing arguments for: \(command)", code: 2)
}

do {
    let result: JSONValue
    switch command {
    case "info":
        result = try await TimotheiaClient().info()
    case "templates":
        result = try await TimotheiaClient().templates()
    case "read":
        let chain = args.count > 2 ? args[2] : TimotheiaClient.defaultChain
        result = try await TimotheiaClient(chain: chain).readDeal(agreementId: args[1])
    case "plan":
        result = try await TimotheiaClient().resolve(need: args.dropFirst().joined(separator: " "))
    case "preview":
        let chain = args.count > 3 ? args[3] : TimotheiaClient.defaultChain
        result = try await TimotheiaClient(chain: chain)
            .preview(to: args[1], calldataHex: args[2])
    case "plan-template":
        let chain = args.count > 5 ? args[5] : TimotheiaClient.defaultChain
        let params: [String: JSONValue] = [
            "chain": .string(chain),
            "payer": .string(args[2]),
            "payee": .string(args[3]),
            "amount": .string(try TimotheiaClient.validateWholeUnits(args[4]))
        ]
        result = try await TimotheiaClient(chain: chain)
            .planTemplate(template: args[1], params: params)
    default:
        fail("unknown command: \(command)", code: 2)
    }
    print(result.serialized())
} catch let error as TimotheiaError {
    fail(error.description, code: 1)
} catch {
    fail(String(describing: error), code: 1)
}
