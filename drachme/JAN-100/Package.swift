// swift-tools-version:5.9
import PackageDescription

let package = Package(
    name: "Timotheia",
    products: [
        .library(name: "Timotheia", targets: ["Timotheia"]),
        .executable(name: "timotheia", targets: ["TimotheiaCLI"])
    ],
    targets: [
        .target(name: "Timotheia"),
        .executableTarget(name: "TimotheiaCLI", dependencies: ["Timotheia"]),
        .testTarget(name: "TimotheiaTests", dependencies: ["Timotheia"])
    ]
)
